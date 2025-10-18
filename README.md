


The **Expenses API** provides a flexible query system to retrieve and filter vehicle-related expenses such as **fuel entries**, **insurance payments**, and **services**.


###  Installation

#### Clone the Repository

```bash
git clone https://github.com/mahmoud-abdelnour/vehicles-expenses-list-task.git
cd vehicles-expenses-list-task
```

#### Install Dependencies
```bash
composer install
```


#### Environment Setup
```bash
cp .env.example .env
```

#### Key Generate
```bash
php artisan key:generate
```

#### Database Migrate
```bash
php artisan migrate
```


#### Seed Database
```bash
php artisan db:seed
```


#### Run
```bash
composer run dev
```

#### Server
http://localhost:8000





###  Overview

| Feature             | Description                                                             |
| ------------------- | ----------------------------------------------------------------------- |
| **Endpoint**        | `/api/expenses`                                                         |
| **Method**          | `GET`                                                                   |
| **Pagination**      | Automatic (cursor-based). Use `topRowsCount` to limit results manually. |
| **Default Sort**    | `created_at DESC`                                                       |





####  Supported Filters

Each filter must be provided using the following structure:

```
filter[FIELD_NAME]=VALUE
```



| Filter Key     | Type                          | Description                                                                                                        | Example                                                                              |
| -------------- | ----------------------------- | ------------------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------ |
| `vehicle_name` | string / comma-separated list | Matches part of the vehicle name                                                                                   | `filter[vehicle_name]=toyota,corolla`                                                |
| `plate_number` | string                        | Matches part of the vehicle plate number                                                                           | `filter[plate_number]=ABC123`                                                        |
| `type`         | list                          | Comma-separated list of expense types to include.<br>**Allowed:** `fuel_entries`, `insurance_payments`, `services` | `filter[type]=fuel_entries,services`                                                 |
| `cost`         | number / range                | Filter by cost amount with operators or ranges                                                                     | `filter[cost]=>50`, `filter[cost.between]=100,500`                                   |
| `created_at`   | date / range                  | Filter by creation date with operators or ranges (ISO format recommended)                                          | `filter[created_at]>=2025-01-01`, `filter[created_at.between]=2025-01-01,2025-12-31` |




#### Filter Operators

| Operator                | Syntax                          | Example                        | Description                        |
| ----------------------- | ------------------------------- | ------------------------------ | ---------------------------------- |
| `=`                     | `filter[field]=value`           | `filter[plate_number]=1234`    | Partial match (`LIKE %value%`)     |
| `in`                    | `filter[field]=value1,value2`   | `filter[vehicle_name]=foo,bar` | Matches any of the given values    |
| `>` / `<` / `>=` / `<=` | `filter[field]=>value`          | `filter[cost]=>100`            | Numeric or date comparison         |
| `between`               | `filter[field.between]=from,to` | `filter[cost.between]=50,900`  | Range comparison (numeric or date) |

When using `.between`, ensure two comma-separated values are provided (e.g. `filter[created_at.between]=2024-01-01,2024-12-31`).



#### Sorting

Use the `sort` query parameter to control ordering.

| Syntax                  | Example                                                                     | Description |
| ----------------------- | --------------------------------------------------------------------------- | ----------- |
| `sort=created_at`       | Ascending by `created_at`                                                   |             |
| `sort=-cost`            | Descending by `cost`                                                        |             |
| `sort=created_at,-cost` | Multi-column sorting (ascending by `created_at`, then descending by `cost`) |             |

**Allowed sort fields:**

* `created_at`
* `cost`


**Default sort:**
If no `sort` parameter is provided, results are automatically ordered by:


```sql
ORDER BY created_at DESC
```


#### Pagination & Limits

| Parameter      | Type    | Default                     | Description                                                                                                    |
| -------------- | ------- | --------------------------- | -------------------------------------------------------------------------------------------------------------- |
| `topRowsCount` | integer | 100                         | Max number of results to return manually (ignored if >100).                                                    |

When no `topRowsCount` is provided, results are paginated automatically using Laravel’s `cursorPaginate(100)`.


#### Response Example

```json
{
  "code": 200,
  "errors": [],
  "data": {
    "data": [
      {
        "id": 3399,
        "vehicle_name": "Donavon Langosh V",
        "plate_number": "4526928",
        "cost": "2.00",
        "created_at": "2020-01-20 12:31:42",
        "type": "fuel_entry"
      },
      {
        "id": 989,
        "vehicle_name": "Rosanna Langosh",
        "plate_number": "3200082",
        "cost": "3.00",
        "created_at": "2020-01-20 12:08:05",
        "type": "fuel_entry"
      }
    ],
    "path": "http://127.0.0.1:8000/api/expenses",
    "per_page": 5,
    "next_cursor": "eyJjcmVhdGVkX2F0IjoiMjAyMC0wMS0yMCAxMjowODowNSIsIl9wb2ludHNUb05leHRJdGVtcyI6dHJ1ZX0",
    "next_page_url": "http://127.0.0.1:8000/api/expenses?cursor=eyJjcmVhdGVkX2F0IjoiMjAyMC0wMS0yMCAxMjowODowNSIsIl9wb2ludHNUb05leHRJdGVtcyI6dHJ1ZX0",
    "prev_cursor": null,
    "prev_page_url": null
  },
  "messages": [
    "Vehicles Expenses List"
  ],
  "meta": []
}
```





### Usage Example 

#### Get all services over $500 in 2025

```http
GET /api/expenses?filter[type]=services&filter[cost]=>500&filter[created_at.between]=2025-01-01,2025-12-31
```

#### Get fuel and insurance entries for vehicle named  Langosh vehicles

```http
GET /api/expenses?filter[vehicle_name]=Langosh&filter[type]=fuel_entries,insurance_payments
```

#### Get top 20 most expensive items

```http
GET /api/expenses?sort=-cost&topRowsCount=20
```




# Endpoint using Spatie Query Builder 
#### Also task done using Spatie Query Builder
```http
GET /api/expensesSpatiesQueryBuilder?filter[vehicle_name]=Langosh&filter[type]=fuel_entrie&sort=-cost
```



### Supported Expense Types

| Type                 | Description                                  | Source Table         |
| -------------------- | -------------------------------------------- | -------------------- |
| `fuel_entries`       | Vehicle fuel fill-ups and fuel costs         | `fuel_entries`       |
| `insurance_payments` | Insurance contract and payment records       | `insurance_payments` |
| `services`           | Vehicle repair and maintenance service costs | `services`           |


