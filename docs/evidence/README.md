# Evidence for the final report

| File | What it shows |
|---|---|
| `test-results.txt` | Output of the 30 automated tests (TC01-TC30 in `tests/Feature/PortalTest.php`) |
| `response-times.json` | 30 timed requests per page and 50 parallel submissions, 8 complaints stored |
| `response-times-10000.json` | The same with 10,000 complaints stored |
| `query-times.json` | Time of four database queries with 10,000 complaints |
| `backup-restore.txt` | Backup and restore check |

## Repeat it
Run the tests (they use an in-memory database):

    php vendor/bin/phpunit --testdox

Measure speed. Use a separate database called `scp_demo`, never the real one.
Set `DB_DATABASE=scp_demo`, `APP_URL=http://127.0.0.1:8001` and
`MAIL_MAILER=array`, then:

    php artisan migrate --seed
    php docs/evidence/seed-demo.php .
    php artisan serve --port=8001
    php docs/evidence/measure.php times.json
    php docs/evidence/volume.php .

All names and complaints in the demo data are made up.