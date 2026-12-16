# Indexing & query tuning notes

Measured on MariaDB 10.11 with **100,000 tasks across 202 users** (generated test data, not the seed).
MySQL 8 produces equivalent plans; MySQL 8 users can run `EXPLAIN ANALYZE` instead of MariaDB's `ANALYZE`.

## Indexes on `tasks`

| Index | Columns | Serves |
|---|---|---|
| `PRIMARY` | `id` | lookups by id (show / update / delete) |
| `idx_tasks_user_status_created` | `user_id, status, created_at` | Q1 (user's tasks by status, newest first), Q3 join, Q4 summary, and the `fk_tasks_user` foreign key (leftmost prefix `user_id`) |
| `idx_tasks_status_created` | `status, created_at` | Q2 (admin: all tasks filtered by status) |
| `idx_tasks_created` | `created_at` | Q2 without a status filter (admin "All" tab) |

Why this column order: equality columns first (`user_id`, `status`), then the sort column (`created_at`).
MySQL can then jump to the exact `(user, status)` range and read it already sorted, so there is no filesort,
and `LIMIT 10` stops after 10 index entries. InnoDB secondary indexes also contain the primary key, so
`ORDER BY created_at DESC, id DESC` is fully covered and the inner "id only" query never touches the table rows.

Other constraints: `users.email` is `UNIQUE` (fast login lookup + no duplicates), `roles.name` is `UNIQUE`,
foreign keys with `ON DELETE CASCADE` for tasks/audit logs and `RESTRICT` for roles (a role in use can't be deleted).
`status` and `priority` are `ENUM`s: 1 byte each, and invalid values are rejected by the database too.

## Q1 — a user's tasks by status (most common query)

```
+----+-------------+-------+-------+-------------------------------+-------------------------------+---------+-------------+------+-------------+
| id | select_type | table | type  | possible_keys                 | key                           | key_len | ref         | rows | Extra       |
+----+-------------+-------+-------+-------------------------------+-------------------------------+---------+-------------+------+-------------+
|  1 | SIMPLE      | u     | const | PRIMARY                       | PRIMARY                       | 4       | const       | 1    |             |
|  1 | SIMPLE      | t     | ref   | idx_tasks_user_status_created | idx_tasks_user_status_created | 5       | const,const | 167  | Using where |
+----+-------------+-------+-------+-------------------------------+-------------------------------+---------+-------------+------+-------------+
```

`key_len 5` = `user_id` (4 bytes) + `status` (1 byte): both equality conditions use the index. No "Using filesort".

Without the composite index (forced with `IGNORE INDEX`) MySQL falls back to `idx_tasks_status_created`, a
`range` scan over ~48,000 rows that then has to filter by user.

## Q2 — admin view of all tasks by status, with owner info

**Before (plain JOIN + LIMIT/OFFSET):** the optimizer started from `users` and built a temporary table:

```
| table | type | key                           | rows | r_rows | Extra                           |
| u     | ALL  | NULL                          | 202  | 202    | Using temporary; Using filesort |
| t     | ref  | idx_tasks_user_status_created | 78   | 165    | Using index condition           |
```

≈ 202 × 165 ≈ 33,000 rows read and sorted to return 10.

**After (deferred join, what the API uses):** page through ids first, then join only those 10 ids.

```
| id | select_type | table      | type   | key                      | rows  | r_rows | Extra                           |
|  1 | PRIMARY     | <derived2> | ALL    | NULL                     | 30    | 10     | Using temporary; Using filesort |
|  1 | PRIMARY     | t          | eq_ref | PRIMARY                  | 1     | 1      |                                 |
|  1 | PRIMARY     | u          | eq_ref | PRIMARY                  | 1     | 1      |                                 |
|  2 | DERIVED     | tasks      | ref    | idx_tasks_status_created | 48663 | 30     | Using where; Using index        |
```

`r_rows = 30` (OFFSET 20 + LIMIT 10) actual index entries read, "Using index" = covering, and the outer
filesort only sorts 10 rows. Same idea for the unfiltered admin list, which walks `idx_tasks_created`.

## Q3 — task counts per user

```
| table | type  | key                           | rows | Extra                                        |
| r     | index | uq_roles_name                 | 2    | Using index; Using temporary; Using filesort |
| u     | ref   | idx_users_role                | 50   |                                              |
| t     | ref   | idx_tasks_user_status_created | 253  | Using index                                  |
```

One grouped query instead of N+1 queries (one per user). `SUM(status = 'todo')` counts conditionally in the
same pass. The tasks side is **index-only** ("Using index"): `user_id` and `status` are both in the composite
index, so no table rows are read. The temporary/filesort is over the ~200 user groups only.

## Q4 — status summary

```
| table | type | key                           | ref   | rows | Extra                    |
| tasks | ref  | idx_tasks_user_status_created | const | 500  | Using where; Using index |
```

Covering index again; grouping is done in index order.

## Other tuning decisions

* **COUNT for pagination** runs on the same `WHERE` and uses the same indexes (index-only).
* **Title search** uses `LIKE '%term%'`, which cannot use a B-tree index. It is always combined with the
  `user_id` filter for normal users, so it only scans that user's rows. At larger scale I would add a
  `FULLTEXT(title, description)` index and use `MATCH ... AGAINST`.
* **Deep pages:** OFFSET still has to skip rows in the index. For very deep pagination the next step is
  keyset pagination (`WHERE (created_at, id) < (:lastCreatedAt, :lastId)`).
* **Prepared statements everywhere** (`PDO::ATTR_EMULATE_PREPARES = false`) protect against SQL injection and
  let MySQL reuse plans.
* An index on `due_date` was considered but left out because no current query filters or sorts by it;
  every extra index slows down writes.

## Reproduce

```sql
-- after loading schema.sql + seed.sql
EXPLAIN SELECT ...;            -- any query from queries.sql with real values
ANALYZE SELECT ...;            -- MariaDB: shows actual rows (r_rows)
EXPLAIN ANALYZE SELECT ...;    -- MySQL 8 equivalent
```
