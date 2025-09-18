# Sheets sync

laravel 12 project as test From Kevin that reads data from google sheets and puts it into mysql tables.  
tables/columns can be different from the sheet, mapping is defined in db config.

## setup

clone & install deps

git clone https://github.com/kevinsada05/kevin-test.git
cd kevin-test
composer install
cp .env.example .env

set db info in .env and add path to service account json

GOOGLE_CREDENTIALSS=#absolute-path

put the json file at storage/app/google/service-account.json.  

I added it to gitignore since it could pose security risks

## google api tokens

go to google cloud console, create a project  
enable Google Sheets API and Google Drive API  
create a service account and generate a key (json file)  
download the json and put it in storage/app/google/service-account.json  
copy the client_email from the json and share your sheets with that email  
in .env set GOOGLE_CREDENTIALSS=/absolute/path/to/service-account.json

## database

php artisan migrate

4 config tables will be created. insert your sources, tabs, mappings and column maps with sql.

## run

php artisan sheets:sync

preview:

php artisan sheets:sync --preview
this will print rows and planned schema changes without writing to DB

it is scheduled daily at 05:00, add cron:

* * * * * cd /path/to/project && php artisan schedule:run >> /tmp/laravel-scheduler.log 2>&1

## notes

columns matched by header name
if config has new col, table will be altered and new col added
one sheet can save to multiple tables



## example config

this is how you can register a sheet, tab and mapping with plain sql:

if you add a new column in Google Sheets, you must also add a mapping row in `sheet_column_maps`.  
  when the sync runs, the table will be altered automatically and the new column populated.


INSERT INTO sheet_sources (id, name, spreadsheet_id, created_at, updated_at)
VALUES (1, 'Main', 'spreadsheet_id', NOW(), NOW());

INSERT INTO sheet_tabs (id, sheet_source_id, tab_title, `range`, header_row, created_at, updated_at)
VALUES (1, 1, 'Sheet1', 'A:ZZ', 1, NOW(), NOW());

INSERT INTO sheet_mappings (id, sheet_tab_id, destination_table, upsert_on, defaults, transforms, created_at, updated_at)
VALUES (1, 1, 'sheet_data', '["date","name"]', '{}', '{}', NOW(), NOW());

INSERT INTO sheet_column_maps (sheet_mapping_id, source_header, dest_column, type, nullable, default_value, created_at, updated_at)
VALUES
(1, 'date', 'date', 'date', 0, NULL, NOW(), NOW()),
(1, 'product_name', 'name', 'string', 1, NULL, NOW(), NOW()),
(1, 'price', 'price_value', 'decimal:10,2', 1, NULL, NOW(), NOW());

if a sync fails, we log them in storage/logs


## ubuntu setup

I included a script at `scripts/bootstrap_ubuntu.sh` that does the full install on a fresh ubuntu server.

usage:

chmod +x scripts/bootstrap_ubuntu.sh
./scripts/bootstrap_ubuntu.sh
