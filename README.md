# IP Tracker Lab

A local XAMPP demonstration that records the connection information a web server
receives. The styled page generates a private capture link. Opening that link
records one visit and returns a blank page; the record appears on the dashboard.

## Requirements

- XAMPP with Apache and MySQL running
- PHP 8.0 or newer (XAMPP 8.0.30 is fine)
- The project folder served by Apache

## Files

| File | Purpose |
| --- | --- |
| `index.php` | Styled link generator with the copyable private links |
| `collect.php` | Token-protected capture endpoint; records the visit and returns a blank page |
| `database.php` | PDO connection, automatic database/table setup, capture token and URL helpers |
| `dashboard.php` | Record table, summary counters and capture-link panel |

## Setup

Place the project in a folder served by Apache. If you keep the source outside
`htdocs`, link it into XAMPP:

```powershell
New-Item -ItemType Junction -Path 'C:\xampp\htdocs\ip-tracker-lab' -Target 'C:\path\to\IpTrackerLab'
```

Start Apache and MySQL, then open:

```text
http://localhost/ip-tracker-lab/
```

The database (`ip_tracker_lab`) and tables are created automatically on first
use. Default XAMPP credentials are user `root` with an empty password.

## Use

1. Open `http://localhost/ip-tracker-lab/`.
2. Copy **Phone / same Wi-Fi** for a phone on the same network, or
   **This computer** for the PC.
3. Open the link on the device you want to record.
4. The page stays blank and one visit is saved.
5. Open the dashboard to see the IP address, browser, operating system, device,
   date, time, language, referrer and user agent.

The phone link uses the PC's LAN IPv4 address (for example
`192.168.x.x`). If the phone cannot connect, confirm that the phone is on the
same Wi-Fi and that Windows Firewall allows Apache. An inbound Apache rule is
normally created by XAMPP.

## What is stored

- IP address seen by Apache (`REMOTE_ADDR`)
- Browser, operating system and device type derived from the User-Agent
- Date and time of the request
- `Accept-Language` header
- Referrer header, when sent
- Full User-Agent string

On a LAN request the server sees the device's private address (such as
`192.168.x.x`), not the public internet address. This project does not call an
external geolocation or ISP service, so it does not store city, ISP or precise
location data.

## Private link

The link contains a random 256-bit token stored in the `settings` table. Requests
without the correct token receive a blank `404` and are not recorded.

To revoke the current link and generate a new one:

```sql
DELETE FROM settings WHERE name = 'capture_token';
```

Reload `index.php` afterwards.

To remove all captures:

```sql
TRUNCATE TABLE visits;
```

## Security notes

This is a local demonstration, not a production tracking service. The dashboard
has no login, and the capture link records without showing a consent prompt.
Keep the project on localhost or a trusted private network, keep the link
private, and only use it on devices you own or have explicit permission to test.
Do not use it to collect other people's data without their knowledge.

## Configuration

Database credentials can be overridden with environment variables:

```text
IP_TRACKER_DB_HOST
IP_TRACKER_DB_PORT
IP_TRACKER_DB_NAME
IP_TRACKER_DB_USER
IP_TRACKER_DB_PASS
IP_TRACKER_TIMEZONE
```
