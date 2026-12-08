-- Релиз B: необязательное поле. Старый код (релиз A) с явным списком колонок остаётся совместимым.
ALTER TABLE courses ADD COLUMN description VARCHAR(255) NULL;
