-- Queries used by the API (see backend/src/Repositories). Placeholders shown as :name.

-- Q1. A user's tasks filtered by status, newest first, paginated (TaskRepository::paginate).
--     Deferred join: the inner query pages through idx_tasks_user_status_created using only the index,
--     then the outer query fetches full rows + owner for just the 10 ids on this page.
SELECT t.id, t.user_id, t.title, t.description, t.status, t.priority, t.category,
       t.due_date, t.created_at, t.updated_at, u.name AS owner_name, u.email AS owner_email
FROM (
    SELECT t.id FROM tasks t
    WHERE t.user_id = :user_id AND t.status = :status
    ORDER BY t.created_at DESC, t.id DESC
    LIMIT 10 OFFSET 0
) page
JOIN tasks t ON t.id = page.id
JOIN users u ON u.id = t.user_id
ORDER BY t.created_at DESC, t.id DESC;

-- Q2. Admin view: all tasks with owner info, optionally filtered by status (same method, no user_id).
SELECT t.id, t.title, t.status, t.priority, t.due_date, t.created_at, u.name AS owner_name, u.email AS owner_email
FROM (
    SELECT t.id FROM tasks t
    WHERE t.status = :status
    ORDER BY t.created_at DESC, t.id DESC
    LIMIT 10 OFFSET 20
) page
JOIN tasks t ON t.id = page.id
JOIN users u ON u.id = t.user_id
ORDER BY t.created_at DESC, t.id DESC;

-- Q3. Task counts per user and status in one pass (UserRepository::allWithTaskCounts).
SELECT u.id, u.name, u.email, r.name AS role, u.created_at,
       COUNT(t.id)                                AS total,
       COALESCE(SUM(t.status = 'todo'), 0)        AS todo,
       COALESCE(SUM(t.status = 'in-progress'), 0) AS in_progress,
       COALESCE(SUM(t.status = 'done'), 0)        AS done
FROM users u
JOIN roles r      ON r.id = u.role_id
LEFT JOIN tasks t ON t.user_id = u.id
GROUP BY u.id, u.name, u.email, r.name, u.created_at
ORDER BY total DESC, u.name;

-- Q4. Dashboard status summary for one user (TaskRepository::countByStatus).
SELECT status, COUNT(*) AS total
FROM tasks
WHERE user_id = :user_id
GROUP BY status;
