-- Wynik zadania CRON jako klucz tłumaczenia z parametrami, a nie gotowy tekst po polsku.
-- Panel /admin/cron-runs pokazuje go w języku osoby, która ogląda historię.
-- Kolumna error zawiera techniczny komunikat wyjątku przy statusie FAILED (jak wpis w logu, bez tłumaczenia).

ALTER TABLE cron_runs RENAME COLUMN message TO error;

ALTER TABLE cron_runs
    ADD COLUMN message_key    varchar(100),
    ADD COLUMN message_params jsonb NOT NULL DEFAULT '{}'::jsonb;

ALTER TABLE cron_runs
    ADD CONSTRAINT cron_runs_message_check CHECK (status <> 'SUCCESS' OR message_key IS NOT NULL);

COMMENT ON COLUMN cron_runs.message_key IS 'Klucz z lang/*.php opisujący wynik zadania, np. cron.result.reservations_completed';
COMMENT ON COLUMN cron_runs.message_params IS 'Parametry do podstawienia w tłumaczeniu, np. {"count": 3}';
COMMENT ON COLUMN cron_runs.error IS 'Komunikat wyjątku, gdy zadanie zakończyło się błędem';
