-- Activities (habits): defined in the app, logged per night for the day and/or the evening before.
-- entries.activities is a JSON object of activity id => parts, e.g. {"sex":["day","evening"]}.
ALTER TABLE entries ADD COLUMN activities TEXT NOT NULL DEFAULT '{}';

-- Sex was an "evening before" tag; it becomes the first activity.
UPDATE entries SET activities = '{"sex":["evening"]}' WHERE evening LIKE '%"sex"%';
UPDATE entries SET evening = REPLACE(REPLACE(REPLACE(evening, ',"sex"', ''), '"sex",', ''), '"sex"', '') WHERE evening LIKE '%"sex"%';

INSERT OR IGNORE INTO settings (key, value) VALUES ('activities', '[{"id":"sex","label":"Sex","icon":"custom-sex"}]');
INSERT OR IGNORE INTO settings (key, value) VALUES ('activities_at', '0');
