-- Seed data for local development.
-- Demo credentials:
--   admin@example.com / Admin@123   (role: admin)
--   user@example.com  / User@123    (role: user)
USE task_manager;

INSERT INTO roles (id, name) VALUES (1, 'admin'), (2, 'user')
  ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO users (id, role_id, name, email, password_hash) VALUES
  (1, 1, 'Admin User', 'admin@example.com', '$2y$10$OYBnRXqaVeN4X7iraUJtnebcvZlroHSMIsYnmMKAk5RIQINWXKHV2'),
  (2, 2, 'Demo User',  'user@example.com',  '$2y$10$DokgvNUh2l7DkEVX9bd81..ivZ3pYlyV.6Z4Gp80aGNiFO2Y5JDha')
  ON DUPLICATE KEY UPDATE email = VALUES(email);

INSERT INTO tasks (user_id, title, description, status, priority, category, due_date) VALUES
  (2, 'Prepare sprint demo',        'Slides and live demo for Friday review',      'in-progress', 'high',   'Work',     CURDATE() + INTERVAL 2 DAY),
  (2, 'Fix login page typo',        'Typo in the password hint text',              'todo',        'low',    'Bug',      CURDATE() + INTERVAL 5 DAY),
  (2, 'Write unit tests for API',   'Cover TaskRepository and AuthController',     'todo',        'medium', 'Work',     CURDATE() + INTERVAL 7 DAY),
  (2, 'Pay electricity bill',       NULL,                                          'done',        'high',   'Personal', CURDATE() - INTERVAL 1 DAY),
  (1, 'Review new user signups',    'Check for spam accounts',                     'todo',        'medium', 'Admin',    CURDATE() + INTERVAL 1 DAY),
  (1, 'Rotate database password',   'Update secret in .env and restart services',  'in-progress', 'high',   'Admin', CURDATE() + INTERVAL 3 DAY);
