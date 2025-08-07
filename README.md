# Printer Monitor

A comprehensive system for monitoring printer counter readings and toner levels.

## Overview

Printer Monitor is a web-based application that allows you to monitor the status of your printers, including page counts and toner levels. The system consists of a frontend/backend web application and an API for a crawler application that collects data from printers using SNMP.

### Features

- Dashboard with key metrics and charts
- Printer management (add, edit, delete, import from CSV)
- OID template management for different printer models
- User management with role-based access control
- API for the crawler application
- Detailed printer statistics with charts
- Toner level visualization

## System Requirements

- PHP 8.4 or higher
- MySQL/MariaDB database
- Web server (Apache, Nginx, etc.)
- SNMP-enabled printers

## Installation

1. Clone the repository to your web server
2. Set up the database connection by configuring environment variables:
   - `DBHOST`: Database host
   - `DBUSER`: Database username
   - `DBPASSWORD`: Database password
   - `DBNAME`: Database name
   - `API_KEY`: API key for the crawler application (optional, defaults to 'default_api_key')
3. Run the setup script to initialize the database:
   ```
   php setup.php
   ```
4. Note the admin username and password displayed after running the setup script
5. Configure your web server to serve the application from the repository root

### Uninstallation

To completely uninstall the Printer Monitor system, a command-line script is provided:

```
php uninstall.php
```

This script will:
1. Drop all database tables created by the application
2. Remove the configuration file

**Note:** This script can only be run from the command line (CLI) and will prompt for confirmation before proceeding.

## Usage

### Web Interface

1. Access the application through your web browser
2. Log in with the admin credentials
3. Add printers manually or import them from CSV
4. Assign OID templates to printers
5. View printer status and statistics

### API

The API provides endpoints for the crawler application to retrieve printer information and submit statistics.

#### Authentication

All API requests must include the `X-API-Key` header with the API key.

#### Endpoints

- `GET /api/printers`: Get all printers
- `GET /api/printers/active`: Get active printers
- `POST /api/statistics`: Submit statistics for a printer

##### Example: Get Active Printers

```
GET /api/printers/active
X-API-Key: your_api_key
```

Response:
```json
{
  "printers": [
    {
      "id": 1,
      "name": "Printer 1",
      "hostname": "printer1.example.com",
      "isActive": true,
      "lastUpdated": "2025-08-07 12:34:56",
      "oids": [
        {
          "oidId": 1,
          "name": "Page Count",
          "oidString": ".1.3.6.1.4.1.1347.42.2.5.1.1.3.1",
          "type": "page_count"
        },
        {
          "oidId": 2,
          "name": "Toner Max",
          "oidString": ".1.3.6.1.2.1.43.11.1.1.8.1.1",
          "type": "toner_max"
        },
        {
          "oidId": 3,
          "name": "Toner Current",
          "oidString": ".1.3.6.1.2.1.43.11.1.1.9.1.1",
          "type": "toner_current"
        }
      ]
    }
  ],
  "callback": {
    "url": "http://example.com/api/statistics",
    "method": "POST"
  }
}
```

##### Example: Submit Statistics

```
POST /api/statistics
X-API-Key: your_api_key
Content-Type: application/json

{
  "printerId": 1,
  "values": [
    {
      "oid": ".1.3.6.1.4.1.1347.42.2.5.1.1.3.1",
      "value": 15884
    },
    {
      "oid": ".1.3.6.1.2.1.43.11.1.1.8.1.1",
      "value": 3000
    },
    {
      "oid": ".1.3.6.1.2.1.43.11.1.1.9.1.1",
      "value": 2400
    }
  ]
}
```

Response:
```json
{
  "status": "success"
}
```

## Crawler Application

The crawler application is responsible for collecting data from printers using SNMP. It should:

1. Retrieve the list of active printers and their OIDs from the API
2. Query each printer using SNMP to get the values for the specified OIDs
3. Submit the collected data to the API

The crawler application is not included in this repository and should be implemented separately.

## System Architecture

The system consists of the following components:

1. **Web Application**: The frontend and backend for managing printers and viewing statistics
2. **API**: Endpoints for the crawler application to retrieve printer information and submit statistics
3. **Database**: Stores printer information, OID templates, statistics, and user data
4. **Crawler Application**: External application that collects data from printers using SNMP

### Database Schema

- `user`: User accounts with authentication and authorization information
- `printer`: Printer information including hostname/IP and status
- `oid_template`: Templates for different printer models
- `oid`: SNMP OIDs for querying printers
- `printer_oid_template`: Association between printers and OID templates
- `statistic`: Printer statistics including page counts and toner levels

## Development

### Testing

A test script is included to verify the functionality of the application:

```
php test.php
```

This script tests:
- Database connection
- Printer CRUD operations
- OID template CRUD operations
- Statistics functionality
- API endpoints

### Code Structure

- `api/`: API endpoints for the crawler application
- `smarty/`: Smarty templates for the frontend
- `src/`: Source code
  - `Database/`: Database wrapper classes
  - `Model/`: Model classes for database entities
  - `bootstrap.php`: Application bootstrap
  - `functions.php`: Utility functions
  - `Login.php`: Authentication functionality
- `*.php`: Controller files for the frontend

## License

This project is licensed under the MIT License - see the LICENSE file for details.

## Credits

Developed by Junie for the Printer Monitor project.