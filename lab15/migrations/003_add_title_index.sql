-- Оптимизация (после диагностики EXPLAIN): индекс под сортировку списка по title.
CREATE INDEX idx_courses_title ON courses (title);
