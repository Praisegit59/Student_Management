-- Student Fees Management System — MySQL schema
CREATE DATABASE IF NOT EXISTS student_fees_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE student_fees_db;

-- One row per student
CREATE TABLE IF NOT EXISTS students (
  id           VARCHAR(50)     NOT NULL PRIMARY KEY,   -- Student ID (e.g. STU2026-014)
  name         VARCHAR(150)    NOT NULL,
  department   VARCHAR(100)    NOT NULL,
  total_fees   DECIMAL(12,2)   NOT NULL DEFAULT 0,
  created_at   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- One row per payment/installment, linked to a student
CREATE TABLE IF NOT EXISTS installments (
  id                  INT AUTO_INCREMENT PRIMARY KEY,
  student_id          VARCHAR(50)     NOT NULL,
  amount              DECIMAL(12,2)   NOT NULL,
  payment_date        DATE            NOT NULL,
  installment_number  INT             NOT NULL,        -- 1, 2, 3, 4, 5 ...
  created_at          TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_installments_student
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  CONSTRAINT uniq_student_installment
    UNIQUE (student_id, installment_number)
) ENGINE=InnoDB;

CREATE INDEX idx_installments_student ON installments(student_id);

-- Convenience view: fees paid, pending, status computed per student
CREATE OR REPLACE VIEW student_fee_summary AS
SELECT
  s.id,
  s.name,
  s.department,
  s.total_fees,
  COALESCE(SUM(i.amount), 0)                         AS fees_paid,
  s.total_fees - COALESCE(SUM(i.amount), 0)           AS pending_fees,
  COUNT(i.id)                                         AS installments_count,
  CASE
    WHEN COALESCE(SUM(i.amount), 0) <= 0            THEN 'Pending'
    WHEN COALESCE(SUM(i.amount), 0) >= s.total_fees  THEN 'Paid'
    ELSE 'Partial'
  END AS payment_status
FROM students s
LEFT JOIN installments i ON i.student_id = s.id
GROUP BY s.id, s.name, s.department, s.total_fees;

-- Optional sample data (remove if not wanted)
-- INSERT INTO students (id, name, department, total_fees) VALUES
--   ('STU2026-001', 'Ananya Rao', 'Computer Science', 120000.00),
--   ('STU2026-002', 'Rohan Mehta', 'Mechanical Engineering', 95000.00);
-- INSERT INTO installments (student_id, amount, payment_date, installment_number) VALUES
--   ('STU2026-001', 30000.00, '2026-01-10', 1),
--   ('STU2026-001', 30000.00, '2026-03-12', 2);
