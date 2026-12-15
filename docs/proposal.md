# Software Requirements Specification (SRS)
## ISP Customer Wi-Fi Management Web Application (PWA)

**Document ID:** SRS-ISP-WIFI-001  
**Version:** 1.1  
**Status:** Proposed / Revised — administrator dashboard added to scope  
**Application Type:** Progressive Web Application (PWA)  
**Framework:** Laravel  
**Frontend:** Blade, Tailwind CSS, Alpine.js  
**Database:** SQLite3  
**Background Processing:** Laravel Queue  
**External Integration:** GenieACS Northbound Interface (NBI)  
**Supported Platforms:** Android, iOS, Desktop Browsers

---

# 1. Introduction

## 1.1 Purpose

This document specifies the functional and non-functional requirements for developing a web application that enables Internet Service Provider (ISP) customers to manage their router's Wi-Fi credentials without accessing the router's administrative panel or requesting assistance from a field technician.

The application shall be developed using Laravel and shall support installation as a Progressive Web Application (PWA) on compatible devices.

The system shall allow authenticated customers to view their assigned router information, retrieve their current Wi-Fi network name (SSID), and request changes to their Wi-Fi SSID and password.

The Laravel application shall serve as both the customer-facing frontend and the backend service responsible for business logic, database operations, authentication, and GenieACS integration.

The system shall also provide ISP administrators with a dedicated dashboard for managing customer accounts, router assignments, router parameter mappings, and configuration requests.

## 1.2 Scope

The system shall provide the following capabilities:

- Customer authentication and session management.
- Customer dashboard.
- Customer account information retrieval.
- Assigned router information retrieval.
- Current Wi-Fi SSID retrieval.
- Wi-Fi SSID modification requests.
- Wi-Fi password modification requests.
- Configuration request monitoring.
- Configuration request history.
- PWA installation support.
- Responsive interface for mobile and desktop devices.
- Background processing of router configuration requests.
- GenieACS integration through its NBI API.
- Mock GenieACS integration for development and testing.
- ISP administrator authentication and role-based access control.
- ISP administrator dashboard.
- Customer account management.
- Router assignment management.
- Router parameter mapping management.
- Cross-customer configuration request monitoring and retry.
- Administrative audit logging.

The system shall provide a customer-facing interface accessible through modern web browsers and shall support installation on compatible devices through the browser's installation mechanism.

The system shall also provide a separate administrator interface, accessible through modern web browsers, for ISP staff to manage customer accounts, router assignments, router parameter mappings, and configuration requests. The administrator interface is not intended for installation as the customer PWA.

## 1.3 Intended Audience

This document is intended for:

- Laravel developers.
- Frontend developers.
- UI/UX designers.
- ISP network administrators.
- Database administrators.
- Software testers.
- Project managers.
- Project stakeholders.

## 1.4 Definitions and Acronyms

| Term | Definition |
|---|---|
| ISP | Internet Service Provider |
| PWA | Progressive Web Application |
| SSID | Service Set Identifier; Wi-Fi network name |
| CPE | Customer Premises Equipment |
| ACS | Auto Configuration Server |
| TR-069 | Technical Report 069 |
| CWMP | CPE WAN Management Protocol |
| GenieACS | Open-source TR-069 Auto Configuration Server |
| NBI | Northbound Interface |
| API | Application Programming Interface |
| ORM | Object-Relational Mapping |
| UI | User Interface |
| UX | User Experience |
| HTTPS | Hypertext Transfer Protocol Secure |
| SPA | Single-Page Application |
| RBAC | Role-Based Access Control |

---

# 2. Overall Description

## 2.1 Product Perspective

The system shall be implemented as a Laravel monolithic web application.

Unlike a traditional mobile application architecture, the frontend and backend shall reside within the same Laravel project.

Laravel shall handle:
- Rendering customer-facing and administrator-facing web pages.
- Customer and administrator authentication.
- Role-based authorization.
- Request validation.
- Business logic.
- Database operations.
- Router management.
- GenieACS communication.
- Background task processing.
- Configuration request monitoring.
- Administrative audit logging.

The frontend shall use Blade templates, Tailwind CSS, and Alpine.js for both the customer-facing and administrator interfaces.

PWA functionality shall be implemented through a web app manifest and service worker.

### 2.1.1 System Architecture

```text
+---------------------------------------+
|   Customer Device / Admin Device      |
|                                       |
| Android / iOS / Desktop               |
|                                       |
| Browser or Installed PWA              |
| (Administrators use a browser only)   |
+-------------------+-------------------+
                    |
                    | HTTPS
                    |
+-------------------v-------------------+
|          Laravel Application          |
|                                       |
| +-----------------------------------+ |
| |          Presentation             | |
| |                                   | |
| | Blade / Tailwind / Alpine.js      | |
| | Customer UI / Admin Dashboard     | |
| | PWA Manifest / Service Worker     | |
| +-----------------------------------+ |
|                                       |
| +-----------------------------------+ |
| |           Application             | |
| |                                   | |
| | Authentication / Authorization    | |
| | Customer Management               | |
| | Administration                    | |
| | Router Management                 | |
| | Wi-Fi Configuration               | |
| | Request Monitoring                | |
| +-----------------------------------+ |
|                                       |
| +-----------------------------------+ |
| |          Infrastructure           | |
| |                                   | |
| | Database / Eloquent ORM           | |
| | Queue / Background Workers        | |
| | GenieACS Integration              | |
| +-----------------------------------+ |
+-------------------+-------------------+
                    |
          +---------+----------+
          |                    |
          v                    v
+------------------+  +------------------+
|     Database     |  |  Queue Workers   |
|                  |  |                  |
| Customers        |  | Configuration   |
| Routers          |  | Task Processing  |
| Requests         |  | Task Monitoring  |
+------------------+  +--------+---------+
                               |
                               | GenieACS NBI
                               |
                     +---------v---------+
                     |     GenieACS      |
                     |                   |
                     | Device Management |
                     | Task Scheduling   |
                     +---------+---------+
                               |
                               | TR-069 / CWMP
                               |
                     +---------v---------+
                     |   Customer Router |
                     +-------------------+
```

## 2.2 User Classes

### 2.2.1 ISP Customer

The primary user of the system.

The customer shall be able to:

- Log in using ISP-provided credentials.
- View account information.
- View assigned router information.
- View current Wi-Fi SSID.
- Submit Wi-Fi credential changes.
- Monitor configuration requests.
- View configuration request history.
- Install the web application on a compatible device.

### 2.2.2 ISP Administrator

The ISP administrator is responsible for managing customer accounts, router assignments, router parameter mappings, and ISP-specific configurations.

The system shall provide a dedicated administrator dashboard, implemented in the same Laravel project but separated from the customer-facing interface and protected by role-based authorization.

The administrator dashboard shall be part of the initial release and shall allow administrators to:

- View a summary of customers, routers, and configuration requests.
- Create, view, update, suspend, and reactivate customer accounts.
- Assign and reassign routers to customers.
- Create, view, update, enable, and disable router parameter mappings.
- Monitor configuration requests across all customers.
- Inspect failed or timed-out requests and retry supported failures.
- Review an audit log of administrative actions.

Administrators shall not impersonate customers or access customer-only pages on a customer's behalf, and customers shall not be able to access administrator functionality.

### 2.2.3 System Administrator

The system administrator shall be responsible for:

- Application deployment.
- Database maintenance.
- Queue worker management.
- GenieACS connectivity.
- Environment configuration.
- Application monitoring.
- Security maintenance.

## 2.3 Operating Environment

| Component | Requirement |
|---|---|
| Backend framework | Laravel |
| Programming language | PHP |
| Frontend templating | Blade |
| CSS framework | Tailwind CSS |
| JavaScript framework | Alpine.js |
| Optional reactive framework | Livewire |
| Database | SQLite3 |
| Queue system | Laravel Queue |
| Queue driver | Database |
| Web server | Apache |
| API communication | HTTPS |
| External integration | GenieACS NBI |
| PWA functionality | Web Manifest and Service Worker |

The application shall support current versions of major browsers, subject to their respective PWA capabilities.

## 2.4 Design and Implementation Constraints

- The system shall be developed using Laravel.
- The frontend and backend shall be maintained within one Laravel project.
- The application shall use a responsive design.
- The application shall support PWA installation.
- All customer-facing and administrator operations shall be processed through Laravel.
- Administrator functionality shall be separated from the customer-facing interface and protected by role-based authorization.
- Administrative actions that change customer, router, mapping, or request data shall be auditable.
- The application shall not communicate directly with GenieACS.
- GenieACS credentials shall never be exposed to the browser.
- All customer-router authorization shall be enforced server-side.
- Router configuration shall support different router manufacturers and models.
- Wi-Fi configuration operations shall support asynchronous execution.
- The system shall support mock GenieACS integration before actual server access is available.

## 2.5 Assumptions and Dependencies

- The ISP has an existing GenieACS installation.
- GenieACS NBI is enabled.
- The ISP can provide the required NBI connectivity information.
- The ISP maintains customer-router associations.
- Customer routers support the necessary remote configuration operations.
- Required Wi-Fi parameter mappings can be identified.
- Customers have internet connectivity when using the application.
- The application will be hosted on a server accessible through HTTPS.
- The ISP can identify which staff require administrator access.
- The ISP has a process for provisioning and revoking administrator accounts.

---

# 3. Functional Requirements

## 3.1 Customer Authentication and Session Management

**FR-WEB-001: Customer Login**

The system shall provide a login interface for customers to authenticate using their ISP-provided credentials.

**FR-WEB-002: Credential Validation**

The system shall validate customer credentials against the application's customer database or an authorized ISP authentication service.

**FR-WEB-003: Authentication Failure**

The system shall display an appropriate error message when authentication fails.

**FR-WEB-004: Session Management**

The system shall establish an authenticated session following successful authentication.

**FR-WEB-005: Logout**

The system shall allow customers to terminate their authenticated sessions.

**FR-WEB-006: Session Expiration**

The system shall automatically invalidate expired sessions and redirect customers to the login screen.

**FR-WEB-007: Account Status Validation**

The system shall verify customer account eligibility before allowing access to protected functionality.

**FR-WEB-008: Unauthorized Access Prevention**

The system shall prevent unauthenticated users from accessing protected pages and operations.

## 3.2 Customer Dashboard

**FR-WEB-009: Dashboard Display**

The system shall display a customer dashboard following successful authentication.

**FR-WEB-010: Customer Information**

The dashboard shall display relevant customer account information.

**FR-WEB-011: Router Summary**

The dashboard shall display the customer's assigned router information.

**FR-WEB-012: Wi-Fi Information**

The dashboard shall display the current Wi-Fi SSID when available.

**FR-WEB-013: Router Management Navigation**

The dashboard shall provide access to the Wi-Fi configuration interface.

**FR-WEB-014: Request Summary**

The dashboard may display the status of the customer's most recent Wi-Fi configuration request.

## 3.3 Router Management

**FR-WEB-015: Retrieve Assigned Router**

The system shall retrieve the router associated with the authenticated customer.

**FR-WEB-016: Router Information**

The system shall display available router information, including:

- Manufacturer.
- Model.
- Serial number.
- Firmware version, when available.
- Management status.
- Current Wi-Fi SSID.

**FR-WEB-017: Router Ownership Verification**

The system shall ensure that customers can only access routers assigned to their accounts.

**FR-WEB-018: Missing Router**

The system shall display an appropriate message when no router is associated with the customer's account.

**FR-WEB-019: Router Availability**

The system shall display the reported management availability of the router when such information is available through GenieACS.

## 3.4 Wi-Fi Configuration

**FR-WEB-020: Retrieve Current Wi-Fi SSID**

The system shall retrieve the current Wi-Fi network name from the associated router through GenieACS.

**FR-WEB-021: Change SSID**

The system shall provide an interface for customers to enter a new Wi-Fi SSID.

**FR-WEB-022: Change Password**

The system shall provide an interface for customers to enter a new Wi-Fi password.

**FR-WEB-023: Password Visibility**

The system shall allow customers to toggle the visibility of the password input.

**FR-WEB-024: Input Validation**

The system shall validate submitted SSID and password values.

Validation shall include:

- Required fields.
- SSID length.
- SSID character restrictions.
- Password length.
- Password character restrictions.
- Router-specific parameter restrictions.

**FR-WEB-025: Configuration Confirmation**

The system shall display a confirmation prompt before submitting configuration changes.

The prompt shall warn customers that changing their Wi-Fi credentials may disconnect currently connected devices.

**FR-WEB-026: Configuration Submission**

The system shall submit validated Wi-Fi configuration requests to the backend processing layer.

**FR-WEB-027: Duplicate Submission Prevention**

The system shall prevent accidental duplicate submissions while an identical request is being processed.

**FR-WEB-028: Submission Feedback**

The system shall display an appropriate response after a configuration request is accepted or rejected.

**FR-WEB-029: Multiple Wi-Fi Bands**

The system shall support configuration of 2.4 GHz and 5 GHz Wi-Fi settings when supported by the router and approved by the ISP.

The initial release may use a single combined configuration interface if the ISP's routers support that arrangement.

## 3.5 Configuration Request Monitoring

**FR-WEB-030: Request Status**

The system shall display the status of submitted Wi-Fi configuration requests.

Supported statuses shall include:

| Status | Description |
|---|---|
| Pending | Request accepted but not yet processed |
| Processing | Configuration task is being submitted or executed |
| Successful | Configuration successfully applied and verified |
| Failed | Configuration could not be applied |
| Timed Out | Request exceeded the configured processing deadline |
| Cancelled | Request cancelled, if supported |

**FR-WEB-031: Request Identification**

Each configuration request shall have a unique identifier.

**FR-WEB-032: Status Retrieval**

The system shall retrieve the latest request status from the database.

**FR-WEB-033: Automatic Status Refresh**

The system may periodically refresh the displayed status while a customer is viewing an active configuration request.

**FR-WEB-034: Pending Request Information**

The system shall inform customers when a configuration request has been accepted but is waiting for the router to become available.

**FR-WEB-035: Successful Configuration**

The system shall display a success message only after sufficient confirmation that the requested settings were applied.

**FR-WEB-036: Failed Configuration**

The system shall display an understandable error message when a configuration request fails.

**FR-WEB-037: Request Persistence**

The system shall preserve configuration request information so customers can retrieve its status after navigating away or reopening the application.

## 3.6 Configuration History

**FR-WEB-038: View Configuration History**

The system shall allow customers to view their previous Wi-Fi configuration requests.

**FR-WEB-039: History Information**

Each history entry shall contain:

- Request date and time.
- Requested SSID.
- Request status.
- Completion date and time, when available.

**FR-WEB-040: History Pagination**

The system shall support pagination or incremental loading of configuration history.

**FR-WEB-041: Password Exclusion**

The system shall not display previously submitted Wi-Fi passwords in configuration history.

## 3.7 Progressive Web Application Functionality

**FR-WEB-042: Web App Manifest**

The system shall provide a valid web app manifest defining the application's:

- Name.
- Short name.
- Application icon.
- Start URL.
- Display mode.
- Theme color.
- Background color.
- Application scope.

**FR-WEB-043: Service Worker**

The system shall implement a service worker to manage static resource caching and appropriate offline behavior.

**FR-WEB-044: Installation Support**

The application shall support installation on compatible Android, iOS, and desktop browsers.

**FR-WEB-045: Android Installation**

The system shall support browser-provided PWA installation mechanisms on compatible Android browsers.

**FR-WEB-046: iOS Installation Instructions**

The system shall provide instructions explaining how users can add the application to their iPhone or iPad home screen.

**FR-WEB-047: Standalone Display**

When installed, the application shall use a standalone display mode where supported.

**FR-WEB-048: Responsive Layout**

The application shall adapt to different screen sizes and orientations.

**FR-WEB-049: Offline Information**

When the network is unavailable, the application shall display an appropriate offline message.

**FR-WEB-050: Offline Configuration Restriction**

The application shall not submit router configuration requests while offline.

**FR-WEB-051: Cached Resource Availability**

The service worker may cache static resources, such as CSS, JavaScript, icons, and offline pages.

Authenticated customer data and sensitive configuration information shall not be exposed through unrestricted caching.

**FR-WEB-052: Application Updates**

The application shall support service worker updates and inform users when a new application version is available, where appropriate.

## 3.8 Error Handling

**FR-WEB-053: Network Errors**

The system shall display appropriate messages when the customer loses internet connectivity.

**FR-WEB-054: Server Errors**

The system shall display a generic error message when unexpected server errors occur.

**FR-WEB-055: Validation Errors**

The system shall display field-specific validation messages.

**FR-WEB-056: Router Unavailability**

The system shall inform customers when their router is unavailable or cannot currently be reached by GenieACS.

**FR-WEB-057: GenieACS Communication Errors**

The system shall handle GenieACS communication failures without exposing internal infrastructure information.

## 3.9 ISP Administrator Dashboard

**FR-WEB-058: Administrator Authentication and Role Separation**

The system shall authenticate ISP administrators and shall distinguish administrator accounts from customer accounts using role-based authorization.

Administrators may use the shared login page and shall be redirected to the administrator dashboard based on their role.

Administrator accounts shall be provisioned by the ISP through a secure administrative process.

**FR-WEB-059: Administrator Dashboard Summary**

The administrator dashboard shall display a summary of:

- Total and active customer accounts.
- Total routers and routers by management status.
- Configuration requests by status.
- Recent failed or timed-out requests requiring attention.

**FR-WEB-060: Customer Account Management**

The system shall allow administrators to:

- List and search customer accounts.
- Create customer accounts.
- View and update customer account details.
- Reset a customer's password.
- Suspend, deactivate, and reactivate customer accounts.

**FR-WEB-061: Customer Account Status Management**

The system shall allow administrators to change a customer's account status.

Changes to account status shall take effect on the customer's next request and shall be recorded in the audit log.

**FR-WEB-062: Router Assignment Management**

The system shall allow administrators to:

- List and search routers.
- Assign a router to a customer.
- Reassign a router to a different customer.
- Update router metadata, including the GenieACS device identifier, serial number, MAC address, manufacturer, model, firmware version, and management status.

**FR-WEB-063: Router Parameter Mapping Management**

The system shall allow administrators to:

- List and search router parameter mappings.
- Create, update, enable, and disable mappings.
- Define the SSID and password parameter paths for a manufacturer, model, and optional firmware version.

**FR-WEB-064: Configuration Request Monitoring**

The system shall allow administrators to:

- List configuration requests across all customers.
- Filter requests by status, customer, router, and date.
- View request details, including the requested SSID, status, timestamps, attempts, and customer-safe error message.
- Identify failed or timed-out requests that may require intervention.

**FR-WEB-065: Failed Request Retry**

The system shall allow administrators to retry supported failed configuration requests.

Retries shall respect the existing idempotency, retry-budget, and status-transition rules.

**FR-WEB-066: Administrative Audit Log**

The system shall record administrative actions that change customer, router, mapping, or request data.

Each audit entry shall include the acting administrator, the action performed, the affected record, and the date and time.

**FR-WEB-067: Administrator Access Control**

The system shall prevent customers and unauthenticated users from accessing administrator routes and operations.

Administrator routes shall be protected by server-side role checks in addition to authentication.

**FR-WEB-068: Administrator Error Handling**

The system shall display understandable error messages to administrators and shall not expose GenieACS credentials, internal infrastructure details, or customer Wi-Fi passwords.

---

# 4. External Interface Requirements

## 4.1 User Interface Requirements

The system shall provide the following pages:

| Page | Description |
|---|---|
| Login | Customer and administrator authentication |
| Dashboard | Customer and router overview |
| Router Details | Assigned router information |
| Wi-Fi Settings | Current SSID and configuration form |
| Confirmation Dialog | Confirmation before submitting changes |
| Request Status | Configuration progress and result |
| Configuration History | Previous configuration requests |
| Account/Profile | Customer account information |
| Installation Guide | PWA installation instructions |
| Offline Page | Network connectivity warning |
| Error Page | General application errors |
| Admin Dashboard | Administrator summary and navigation |
| Customer Management | List, create, edit, suspend, and reactivate customers |
| Router Assignment | List, assign, and update routers |
| Parameter Mappings | Manage router SSID/password parameter mappings |
| Request Monitoring | Cross-customer request list, details, and retry |
| Audit Log | Administrative action history |

The administrator pages shall use a separate layout and navigation from the customer-facing pages.

## 4.2 Frontend Requirements

The frontend shall use:

- Blade templates for page rendering.
- Tailwind CSS for responsive styling.
- Alpine.js for interactive components.
- JavaScript for browser-specific functionality.
- Web App Manifest for PWA installation metadata.
- Service Worker for caching and offline handling.

Livewire may be introduced if reactive server-driven components become necessary.

The administrator interface shall use the same Blade, Tailwind CSS, and Alpine.js stack but shall not be included in the customer PWA manifest or service worker scope.

## 4.3 Browser Compatibility

The application shall target:

- Google Chrome on Android.
- Safari on iOS.
- Google Chrome on desktop.
- Microsoft Edge on desktop.
- Safari on macOS.

The application shall provide graceful fallbacks for unsupported browser features.

PWA installation behavior may differ between browsers and operating systems.

## 4.4 Database Interface

The application shall communicate with the database through Laravel's Eloquent ORM and database query facilities.

Direct database access from the browser shall not be permitted.

## 4.5 GenieACS NBI Interface

The backend shall communicate with GenieACS using its Northbound Interface.

Expected operations include:

| Operation | HTTP Method | Purpose |
|---|---|---|
| Retrieve devices | GET | Retrieve registered devices |
| Retrieve device details | GET | Retrieve router information |
| Retrieve parameters | GET | Retrieve Wi-Fi parameters |
| Create configuration task | POST | Submit Wi-Fi changes |
| Retrieve tasks | GET | Monitor task execution |
| Retry task | POST | Retry supported failed tasks |

The implementation shall follow the NBI API specification for the client's installed GenieACS version.

---

# 5. Database Requirements

## 5.1 General Requirements

The application shall use a relational database to store customer accounts, router associations, configuration requests, and related application information.

Database migrations shall be used to manage schema changes.

## 5.2 Users Table

Suggested fields:

| Field | Type | Description |
|---|---|---|
| id | BIGINT | Primary key |
| isp_customer_id | VARCHAR | ISP customer identifier |
| name | VARCHAR | Customer name |
| email | VARCHAR | Customer email, if available |
| username | VARCHAR | Login identifier |
| password | VARCHAR | Hashed authentication password |
| role | VARCHAR | Account role: `customer` or `admin` |
| status | VARCHAR | Account status |
| created_at | TIMESTAMP | Creation date |
| updated_at | TIMESTAMP | Last update |

## 5.3 Routers Table

Suggested fields:

| Field | Type | Description |
|---|---|---|
| id | BIGINT | Primary key |
| user_id | BIGINT | Associated customer |
| genieacs_device_id | VARCHAR | GenieACS device identifier |
| serial_number | VARCHAR | Router serial number |
| mac_address | VARCHAR | Router MAC address |
| manufacturer | VARCHAR | Router manufacturer |
| model | VARCHAR | Router model |
| firmware_version | VARCHAR | Firmware version |
| status | VARCHAR | Management status |
| created_at | TIMESTAMP | Creation date |
| updated_at | TIMESTAMP | Last update |

## 5.4 Wi-Fi Change Requests Table

Suggested fields:

| Field | Type | Description |
|---|---|---|
| id | BIGINT | Primary key |
| router_id | BIGINT | Associated router |
| user_id | BIGINT | Requesting customer |
| genieacs_task_id | VARCHAR | GenieACS task identifier |
| requested_ssid | VARCHAR | Requested SSID |
| status | VARCHAR | Request status |
| error_message | TEXT | Error description |
| submitted_at | TIMESTAMP | Submission time |
| completed_at | TIMESTAMP | Completion time |
| created_at | TIMESTAMP | Creation date |
| updated_at | TIMESTAMP | Last update |

Wi-Fi passwords shall not be stored in plaintext.

If temporary credential storage is required for task retries, it shall use encrypted, short-lived storage with restricted access and automatic deletion.

## 5.5 Router Parameter Mappings Table

The application should support a configurable mapping table to accommodate different router manufacturers and models.

Suggested fields:

| Field | Description |
|---|---|
| id | Primary key |
| manufacturer | Router manufacturer |
| model | Router model |
| firmware_version | Optional firmware identifier |
| data_model | TR-181 or TR-098 |
| ssid_parameter | SSID parameter path |
| password_parameter | Password parameter path |
| enabled | Mapping availability |

The application shall use the appropriate parameter mapping when communicating with GenieACS.

## 5.6 Administrative Audit Logs Table

Suggested fields:

| Field | Type | Description |
|---|---|---|
| id | BIGINT | Primary key |
| admin_user_id | BIGINT | Administrator who performed the action |
| action | VARCHAR | Action performed |
| auditable_type | VARCHAR | Affected record type |
| auditable_id | BIGINT | Affected record identifier |
| changes | TEXT | JSON-encoded before/after values, excluding secrets |
| ip_address | VARCHAR | Source IP address, when available |
| created_at | TIMESTAMP | Action time |

Audit logs shall not contain Wi-Fi passwords, GenieACS credentials, or other secrets.

---

# 6. Application Architecture and Implementation Requirements

## 6.1 Suggested Laravel Project Structure

```text
isp-wifi-management/
│
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php
│   │   │   ├── DashboardController.php
│   │   │   ├── RouterController.php
│   │   │   ├── WifiController.php
│   │   │   ├── HistoryController.php
│   │   │   └── Admin/
│   │   │       ├── DashboardController.php
│   │   │       ├── CustomerController.php
│   │   │       ├── RouterController.php
│   │   │       ├── RouterParameterMappingController.php
│   │   │       ├── WifiRequestController.php
│   │   │       └── AuditLogController.php
│   │   │
│   │   ├── Requests/
│   │   │   ├── LoginRequest.php
│   │   │   ├── ChangeWifiRequest.php
│   │   │   └── Admin/
│   │   │       ├── StoreCustomerRequest.php
│   │   │       ├── UpdateCustomerRequest.php
│   │   │       ├── StoreRouterRequest.php
│   │   │       ├── UpdateRouterRequest.php
│   │   │       └── RouterParameterMappingRequest.php
│   │   │
│   │   └── Middleware/
│   │       └── EnsureAdmin.php
│   │
│   ├── Models/
│   │   ├── User.php
│   │   ├── Router.php
│   │   ├── WifiChangeRequest.php
│   │   ├── RouterParameterMapping.php
│   │   └── AdminAuditLog.php
│   │
│   ├── Services/
│   │   ├── GenieACS/
│   │   │   ├── Contracts/
│   │   │   │   └── GenieAcsClient.php
│   │   │   ├── GenieAcsApiClient.php
│   │   │   ├── MockGenieAcsClient.php
│   │   │   └── GenieAcsService.php
│   │   │
│   │   ├── RouterService.php
│   │   └── WifiConfigurationService.php
│   │
│   ├── Jobs/
│   │   ├── ApplyWifiConfiguration.php
│   │   └── MonitorGenieAcsTask.php
│   │
│   ├── Enums/
│   │   └── WifiRequestStatus.php
│   │
│   └── Exceptions/
│       └── GenieAcsException.php
│
├── config/
│
├── database/
│   ├── migrations/
│   ├── seeders/
│   └── factories/
│
├── public/
│   ├── manifest.json
│   ├── service-worker.js
│   └── images/
│
├── resources/
│   ├── views/
│   │   ├── layouts/
│   │   ├── auth/
│   │   ├── dashboard/
│   │   ├── router/
│   │   ├── wifi/
│   │   ├── history/
│   │   ├── admin/
│   │   │   ├── dashboard/
│   │   │   ├── customers/
│   │   │   ├── routers/
│   │   │   ├── mappings/
│   │   │   ├── requests/
│   │   │   └── audit-logs/
│   │   └── components/
│   │
│   ├── css/
│   └── js/
│
├── routes/
│   └── web.php
│
└── ...
```

## 6.2 GenieACS Integration Abstraction

The system shall implement a service abstraction that separates GenieACS communication from application business logic.

Suggested interface:

```php
interface GenieAcsClient
{
    public function getDevice(string $deviceId);

    public function getWifiSettings(string $deviceId);

    public function changeWifiSettings(
        string $deviceId,
        array $parameters
    );

    public function getTask(string $taskId);

    public function retryTask(string $taskId);
}
```

Two implementations shall be provided:

1. MockGenieAcsClient: Simulates GenieACS operations for development and automated testing.
2. GenieAcsApiClient: Communicates with the actual GenieACS NBI API.

The application shall select the implementation through environment-specific configuration and dependency injection.

## 6.3 Background Processing

The application shall use Laravel Queue for asynchronous router configuration operations.

Expected workflow:

1. Customer submits new Wi-Fi credentials.
2. Laravel validates the request.
3. Laravel verifies customer-router ownership.
4. Laravel creates a configuration request record.
5. Laravel dispatches a background job.
6. The background job communicates with GenieACS.
7. GenieACS accepts or executes the task.
8. Laravel stores the GenieACS task identifier.
9. A monitoring job checks the task's execution status.
10. Laravel verifies the resulting configuration when supported.
11. Laravel updates the configuration request status.

The application shall distinguish between task acceptance, task execution, and verified configuration success.

Administrator-initiated retries shall use the same background processing workflow and status rules as customer-initiated requests.

## 6.4 Task Retry and Idempotency

The application shall implement controlled retry behavior.

Requirements:

- Prevent unintended duplicate configuration tasks.
- Track the number of attempts.
- Use configurable retry intervals.
- Prevent indefinite retries.
- Record terminal failures.
- Check existing task state before retrying operations with uncertain outcomes.
- Ensure administrator-initiated retries do not bypass idempotency or retry limits.

---

# 7. Non-Functional Requirements

## 7.1 Performance

**NFR-WEB-001:** Normal application pages should load within three seconds under expected network conditions.

**NFR-WEB-002:** Configuration requests shall be processed asynchronously when appropriate.

**NFR-WEB-003:** GenieACS HTTP requests shall use configurable connection and response timeouts.

**NFR-WEB-004:** Database queries shall use appropriate indexes.

**NFR-WEB-005:** Background task monitoring shall avoid excessive GenieACS requests.

## 7.2 Security

**NFR-WEB-006:** All production communications shall use HTTPS.

**NFR-WEB-007:** Customer passwords shall be stored using secure password hashing.

**NFR-WEB-008:** The application shall use Laravel's authentication and authorization mechanisms.

**NFR-WEB-009:** CSRF protection shall be enabled for state-changing browser requests.

**NFR-WEB-010:** GenieACS credentials shall be stored securely outside publicly accessible application files.

**NFR-WEB-011:** The application shall never expose GenieACS credentials to the browser.

**NFR-WEB-012:** Customer-router ownership shall be verified server-side.

**NFR-WEB-013:** Wi-Fi passwords shall not be logged or stored in plaintext.

**NFR-WEB-014:** Sensitive pages shall not be cached by the service worker.

**NFR-WEB-015:** The application shall implement appropriate rate limiting.

**NFR-WEB-016:** All incoming data shall undergo server-side validation.

**NFR-WEB-017:** Production error responses shall not expose stack traces or sensitive infrastructure information.

**NFR-WEB-018:** Session cookies shall use appropriate Secure, HttpOnly, and SameSite attributes.

## 7.3 Reliability

**NFR-WEB-019:** Temporary GenieACS failures shall not result in lost configuration request records.

**NFR-WEB-020:** Background jobs shall support controlled retries.

**NFR-WEB-021:** Configuration request statuses shall reflect the actual execution state as accurately as possible.

**NFR-WEB-022:** The application shall recover gracefully from temporary network interruptions.

## 7.4 Usability

**NFR-WEB-023:** The interface shall be understandable to customers with limited technical knowledge.

**NFR-WEB-024:** The application shall provide responsive layouts for mobile and desktop devices.

**NFR-WEB-025:** Forms shall provide clear input instructions and validation feedback.

**NFR-WEB-026:** Customers shall receive understandable configuration status messages.

**NFR-WEB-027:** The application shall provide appropriate PWA installation instructions.

## 7.5 Maintainability

**NFR-WEB-028:** Application logic shall be separated into controllers, services, models, and jobs.

**NFR-WEB-029:** GenieACS communication shall be isolated in an independent integration layer.

**NFR-WEB-030:** Database schema changes shall use Laravel migrations.

**NFR-WEB-031:** Environment-specific configuration shall be externalized.

**NFR-WEB-032:** Important business logic shall have automated tests.

## 7.6 Scalability

**NFR-WEB-033:** The application shall support increasing numbers of customers and routers.

**NFR-WEB-034:** Queue workers shall be independently scalable.

**NFR-WEB-035:** Database operations and external API requests shall be managed efficiently.

## 7.7 Administration and Audit

**NFR-WEB-036:** Administrator routes and operations shall require an authenticated user with the administrator role.

**NFR-WEB-037:** Administrative actions that change customer, router, mapping, or request data shall be recorded in an audit log.

**NFR-WEB-038:** The administrator interface shall be separated from the customer-facing interface and shall not be included in the customer PWA manifest or service worker scope.

**NFR-WEB-039:** Administrator sessions and customer sessions shall not be interchangeable; a customer account shall never gain administrator privileges through request manipulation.

---

# 8. Error Handling Requirements

## 8.1 General Error Handling

The application shall display understandable error messages to customers while retaining technical details in server logs.

## 8.2 Expected Error Scenarios

| Scenario | Expected Behavior |
|---|---|
| Invalid login | Display authentication error |
| Expired session | Redirect to login |
| No assigned router | Display appropriate message |
| Invalid SSID | Display validation error |
| Invalid password | Display validation error |
| Router offline | Indicate pending or unavailable status |
| GenieACS unavailable | Log failure and apply configured retry policy |
| Task execution failure | Mark request as failed |
| Task timeout | Mark request as timed out |
| Internet disconnected | Display offline message |
| Unexpected server error | Display generic error page |
| Unauthorized administrator access | Return 403 and log the attempt |
| Invalid administrative action | Display validation error and preserve data |
| Administrator retries a non-retryable request | Reject the retry with an explanatory message |

---

# 9. Testing Requirements

## 9.1 Unit Testing

The application shall test:

- Authentication logic.
- Customer-router association.
- Authorization rules.
- SSID validation.
- Password validation.
- Router parameter mappings.
- Configuration request creation.
- Task status interpretation.
- Retry logic.
- Error handling.
- Administrator authorization rules.
- Administrative audit logging.
- Administrator form validation for customer, router, and mapping data.

## 9.2 Feature Testing

The application shall test:

- Customer login and logout.
- Dashboard display.
- Router information retrieval.
- Wi-Fi information retrieval.
- Wi-Fi configuration submission.
- Configuration status retrieval.
- Configuration history.
- Unauthorized resource access prevention.
- Administrator login and dashboard access.
- Customer account management.
- Router assignment management.
- Parameter mapping management.
- Cross-customer request monitoring and retry.
- Customer access denial for administrator routes.
- Audit log recording.

## 9.3 PWA Testing

The application shall be tested for:

- Valid web app manifest.
- Correct application icons.
- Installation behavior.
- Standalone display mode.
- Service worker registration.
- Static resource caching.
- Offline page behavior.
- Service worker updates.
- Responsive layout.
- Session persistence.
- Browser compatibility.

Testing shall include actual mobile devices where available.

## 9.4 Mock GenieACS Testing

The mock GenieACS implementation shall simulate:

- Successful device retrieval.
- Missing devices.
- Successful parameter retrieval.
- Successful task submission.
- Pending tasks.
- Successful task execution.
- Failed tasks.
- Offline routers.
- GenieACS connection failures.
- Task timeouts.

## 9.5 Actual GenieACS Integration Testing

After receiving access to the client's GenieACS infrastructure, the system shall be tested using a physical test router.

Testing shall include:

1. Verifying NBI connectivity.
2. Retrieving a registered router.
3. Identifying supported Wi-Fi parameter paths.
4. Retrieving current Wi-Fi information.
5. Submitting an SSID change.
6. Submitting a password change.
7. Monitoring GenieACS task execution.
8. Verifying the resulting router configuration.
9. Testing router offline behavior.
10. Testing failure and retry handling.

## 9.6 Test Scenarios

| Test ID | Scenario | Expected Result |
|---|---|---|
| TC-WEB-001 | Valid customer login | Authentication succeeds |
| TC-WEB-002 | Invalid credentials | Authentication rejected |
| TC-WEB-003 | Access protected page without login | Redirect to login |
| TC-WEB-004 | Retrieve assigned router | Router information displayed |
| TC-WEB-005 | Retrieve current SSID | SSID displayed |
| TC-WEB-006 | Submit valid Wi-Fi configuration | Request created |
| TC-WEB-007 | Submit invalid credentials | Validation error displayed |
| TC-WEB-008 | Unauthorized router access | Access denied |
| TC-WEB-009 | GenieACS accepts task | Task ID stored |
| TC-WEB-010 | Task remains pending | Request remains pending |
| TC-WEB-011 | Task successfully executes | Configuration verified |
| TC-WEB-012 | Task fails | Request marked failed |
| TC-WEB-013 | Router offline | Appropriate pending/unavailable behavior |
| TC-WEB-014 | GenieACS unavailable | Error handled and logged |
| TC-WEB-015 | Duplicate submission | Duplicate operation prevented |
| TC-WEB-016 | Retrieve configuration history | Correct history displayed |
| TC-WEB-017 | Access application offline | Offline message displayed |
| TC-WEB-018 | Install on Android | Installation works on supported browser |
| TC-WEB-019 | Add to iOS home screen | Application opens in supported standalone mode |
| TC-WEB-020 | Reload installed PWA | Application and session behave correctly |
| TC-WEB-021 | Inspect browser cache | Sensitive data is not exposed |
| TC-WEB-022 | GenieACS mock enabled | System works without actual ACS access |
| TC-WEB-023 | Customer accesses administrator route | Access denied (403) |
| TC-WEB-024 | Administrator views dashboard summary | Summary displayed |
| TC-WEB-025 | Administrator creates a customer account | Account created and audited |
| TC-WEB-026 | Administrator suspends a customer | Customer signed out on next request |
| TC-WEB-027 | Administrator assigns a router | Router associated with customer |
| TC-WEB-028 | Administrator registers a parameter mapping | Mapping available for Wi-Fi changes |
| TC-WEB-029 | Administrator retries a failed request | Retry follows existing status rules |
| TC-WEB-030 | Administrator action is recorded | Audit entry contains actor, action, and target |

---

# 10. Deployment Requirements

## 10.1 Server Environment

The production server shall support:

- PHP and Laravel.
- SQLite3.
- Apache.
- HTTPS.
- Laravel queue workers.
- Secure network connectivity to GenieACS.
- Scheduled task execution.
- Administrator account provisioning.

## 10.2 Environment Configuration

The following are proposed environment variables:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://wifi.example.com

DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/isp_wifi.sqlite

QUEUE_CONNECTION=database

GENIEACS_DRIVER=api
GENIEACS_BASE_URL=https://acs.example.com
GENIEACS_NBI_PORT=7557
GENIEACS_USERNAME=
GENIEACS_PASSWORD=
GENIEACS_TIMEOUT=30
```

These values are illustrative. Actual configuration shall depend on the client's infrastructure.

## 10.3 Network Connectivity

The application server shall be able to securely communicate with GenieACS NBI.

If GenieACS is hosted inside the ISP's private network, an approved network connectivity solution shall be established.

Possible solutions include:

- VPN connectivity.
- Private network routing.
- Secure reverse proxy.
- Other ISP-approved network arrangements.

The GenieACS NBI shall not be unnecessarily exposed to the public internet.

## 10.4 Queue Management

Production deployment shall include:

- Laravel queue workers.
- Failed job monitoring.
- Retry configuration.
- Job timeout configuration.
- Queue monitoring.
- Logging.

## 10.5 HTTPS and PWA Requirements

The production application shall use HTTPS.

The application shall provide:

- A valid web app manifest.
- Appropriate application icons.
- A registered service worker.
- A valid application scope.
- A standalone display configuration.
- An offline fallback page.

## 10.6 Backup and Recovery

The application shall implement database backup procedures.

Customer accounts, router assignments, and configuration request history shall be recoverable following system failures.

## 10.7 Administrator Access

Production deployment shall include:

- At least one provisioned administrator account.
- A documented process for provisioning and revoking administrator access.
- Verification that administrator routes are inaccessible to customer accounts.
- Audit log storage and retention.

---

# 11. External Dependencies and Client Responsibilities

The following information shall be requested from the ISP client before production integration.

## 11.1 GenieACS Infrastructure

- GenieACS server URL or IP address.
- NBI port.
- Installed GenieACS version.
- NBI authentication method.
- Required credentials or access mechanism.
- Network access requirements.
- Test environment availability.

## 11.2 Router Information

- Router manufacturers.
- Exact router models.
- Firmware versions.
- Supported TR-069 data models.
- SSID parameter paths.
- Wi-Fi password parameter paths.
- Supported Wi-Fi bands.
- Existing GenieACS provisions and presets.

## 11.3 Customer Information

- Customer identification method.
- Customer-router assignment information.
- Customer eligibility rules.
- Existing customer management API or database, if available.

## 11.4 Testing Resources

- Test customer account.
- Physical test router.
- GenieACS NBI access.
- Technical contact familiar with the GenieACS installation.

## 11.5 Business Requirements

The ISP shall define:

- Maximum configuration requests per customer.
- Configuration cooldown periods.
- Offline router handling.
- Task timeout limits.
- Retry policies.
- Supported Wi-Fi bands.
- Customer eligibility restrictions.
- Administrator roles and permissions.
- Administrator account provisioning and revocation process.
- Audit log retention requirements.

---

# 12. Out of Scope

The ISP administrator dashboard described in §3.9 is included in the initial release. The following functionalities remain excluded unless separately commissioned:

- Full router administration.
- Router firmware updates.
- Router reboot functionality.
- Internet subscription management.
- Billing and payment processing.
- Bandwidth monitoring.
- Connected-device management.
- Customer support chat.
- ISP technician management.
- Network-wide monitoring dashboard.
- General-purpose GenieACS administration.

---

# 13. Future Enhancements

Potential future features include:

- Guest Wi-Fi management.
- Separate 2.4 GHz and 5 GHz configuration.
- Router reboot requests.
- Connected-device monitoring.
- Push notifications.
- Customer profile management.
- Advanced administrator reporting and bulk operations.
- Customer management system integration.
- Network diagnostics.
- Detailed configuration change audit exports.
- Multiple router management.

---

# 14. Acceptance Criteria

The application shall be considered acceptable when:

1. Customers can authenticate using valid ISP account credentials.
2. Customers can access the application through a browser.
3. Customers can install the application as a PWA on supported devices.
4. Customers can view their assigned router information.
5. Customers can view their current Wi-Fi SSID.
6. Customers can submit new SSID and password values.
7. The system validates all configuration requests.
8. Customer-router ownership is verified before configuration operations.
9. Configuration tasks are submitted through GenieACS NBI.
10. Configuration requests can be monitored asynchronously.
11. The system distinguishes queued tasks from successfully applied configurations.
12. Customers can view their configuration history.
13. The application handles unavailable routers and GenieACS connection failures.
14. Sensitive credentials are protected.
15. The application works with a mock GenieACS implementation without actual server access.
16. The application successfully integrates with the client's actual GenieACS infrastructure and supported test routers.
17. The application provides a responsive interface for supported mobile and desktop browsers.
18. Administrators can authenticate and access a dedicated administrator dashboard.
19. Administrators can manage customer accounts, including creating, updating, suspending, and reactivating accounts.
20. Administrators can assign routers and manage router parameter mappings.
21. Administrators can monitor configuration requests across customers and retry supported failures.
22. Administrative actions are recorded in an audit log.
23. Customers cannot access administrator routes or operations.

---

# 15. Approval

| Role | Name | Signature | Date |
|---|---|---|---|
| Project Client | | | |
| Developer | | | |
| Technical Reviewer | | | |

**End of Document**