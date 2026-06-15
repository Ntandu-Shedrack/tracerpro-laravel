# TracePro

TracePro is a high-performance, multi-tenant asset and category tracking API platform built with Laravel 13, Sanctum, and Google 2FA. Designed to offer flexible, dynamic asset tracking, TracePro enables organizations to organize their projects, define custom metadata category schemas, log detailed audit trails of activities, and securely authenticate users.

---

## 🚀 Key Features

### 🏢 Multi-Tenant Organization Management
- **Domain-Based Suggestions**: Recommends existing organizations to users based on their verified business email domain (ignores common free email providers like Gmail, Yahoo, etc.).
- **Flexible Onboarding Workflow**:
  - **Join Requests**: Users can request to join matching domain organizations, subject to administrative approval or automatic admission depending on settings.
  - **Invitations**: Direct email invites with secure token verification, roles setup, and accept/decline flows.
  - **Approve/Reject Workflow**: Complete admin management endpoints to handle pending join requests.
- **Roles & Permissions**: Role-based access control with `Owner`, `Admin`, and `Member` states.
- **Context Switching**: Quickly switch the user's active organization context.

### 📋 Project, Category & Asset Tracking
- **Category Schema Editor**: Define project categories with dynamic custom attributes schemas (JSON array).
- **Dynamic Asset Values**: Assets are identified by barcode and mapped to flexible key-value attributes matching category-defined fields.
- **Bulk Import Engine**: Rapidly import assets from CSV files or JSON inputs. It features auto-detection of new category attributes (evolving the schema) and automatically creates missing categories if required.

### 🛡️ Secure Auth Suite & 2FA
- **Sanctum API Tokens**: Multi-device login, active tokens listing, and granular token revocation (revoke self, revoke specific token, or revoke other active sessions).
- **Two-Factor Authentication (2FA)**: Full Google Authenticator integration generating secure SVG QR codes and recovery keys.
- **Profile & Security**: Endpoints for profile updates, password rotation, and safe account deletion (clears dependencies, memberships, and active tokens).

### 📊 Real-Time Analytics Dashboard
- Comprehensive metrics at a glance: project, category, asset, and member counts.
- Dynamic asset additions growth calculating month-over-month growth rate.
- Month-by-month asset creation chart data covering the last 6 months.
- Category asset distribution (active vs total).
- Status-based lifecycle distribution.
- Live recent activity feed.

### 📝 Activity Logging (Audit Trail)
- Automatically logs all CRUD actions across projects, assets, categories, and memberships.
- Records user contexts, actions, and before/after states of changed fields.

---

## 🛠️ Technology Stack

- **PHP**: `^8.3` (Optimized for PHP `8.4` standards)
- **Framework**: Laravel `^13.8` (Core router, migrations, models, Eloquent resources, and queueing)
- **Authentication**: Laravel Sanctum `^4.0` (API Token authentication)
- **Security & 2FA**: Google2FA (`pragmarx/google2fa`) & Bacon QR Code (`bacon/bacon-qr-code`)
- **Database**: PostgreSQL (Default connection configured)
- **Testing**: PHPUnit `^12.5`
- **Formatting & Style**: Laravel Pint `^1.27`
- **Local Dev Tools**: Laravel Pail `^1.2.5` & Laravel Boost `^2.2`

---

## ⚙️ Getting Started

### Prerequisites
Make sure your system satisfies these requirements:
- PHP >= 8.3 (PHP 8.4 recommended)
- Composer
- PostgreSQL
- Node.js & NPM

### Setup & Installation
The easiest way to initialize the application is by using the preconfigured `setup` script:

```bash
composer run setup
```

This automated script will:
1. Install Composer dependencies.
2. Create your `.env` file from `.env.example` if it does not exist.
3. Generate the application encryption key.
4. Run database migrations.
5. Install and compile frontend assets.

#### Manual Configuration (Alternative)
If you prefer setting up manually, run the following commands:
```bash
# 1. Install PHP dependencies
composer install

# 2. Configure Environment
cp .env.example .env
php artisan key:generate

# 3. Migrate database
php artisan migrate --force

# 4. Install and compile CSS/Vite dependencies
npm install
npm run build
```

---

## 💻 Local Development

Run the following command to start the unified development environment:

```bash
composer run dev
```

This starts concurrently:
*   **PHP server**: `php artisan serve`
*   **Queue listener**: `php artisan queue:listen`
*   **Pail logging listener**: `php artisan pail`
*   **Vite dev server**: `npm run dev`

---

## 🧪 Running Tests

A comprehensive suite of feature and unit tests is included. Run the test suite using PHPUnit:

```bash
# Run all tests
composer run test

# Or run tests using artisan directly
php artisan test --compact
```

---

## 📖 API Endpoints Reference

Below is a summary of the available API routes. Authenticated routes require an `Authorization: Bearer <token>` header.

### Authentication & Profile
| Method | Endpoint | Description | Auth Required |
|:---|:---|:---|:---:|
| `POST` | `/api/register` | Register a new user | No |
| `POST` | `/api/login` | Login and receive an API token | No |
| `POST` | `/api/logout` | Revoke all active sessions | Yes |
| `POST` | `/api/forgot-password` | Send reset password email | No |
| `POST` | `/api/reset-password` | Reset password using email token | No |
| `GET` | `/api/user` | Fetch the current authenticated user | Yes |
| `PATCH` | `/api/user/profile` | Update user profile details | Yes |
| `PUT` | `/api/user/password` | Rotate/update account password | Yes |
| `DELETE`| `/api/user` | Permanently delete account | Yes |

### Two-Factor Authentication (2FA)
| Method | Endpoint | Description | Auth Required |
|:---|:---|:---|:---:|
| `POST` | `/api/user/two-factor` | Initiate 2FA (Returns SVG QR code and key) | Yes |
| `POST` | `/api/user/two-factor/confirm`| Confirm and finalize 2FA with verification code | Yes |
| `DELETE`| `/api/user/two-factor` | Disable 2FA (Requires password verification) | Yes |

### Access Tokens (Sanctum)
| Method | Endpoint | Description | Auth Required |
|:---|:---|:---|:---:|
| `GET` | `/api/tokens` | List all active access tokens | Yes |
| `DELETE`| `/api/tokens` | Revoke all other access tokens/sessions | Yes |
| `DELETE`| `/api/tokens/current` | Revoke the current access token | Yes |
| `DELETE`| `/api/tokens/{tokenId}` | Revoke a specific access token by ID | Yes |

### Organizations
| Method | Endpoint | Description | Auth Required |
|:---|:---|:---|:---:|
| `GET` | `/api/organizations` | List organizations user is a member of | Yes |
| `POST` | `/api/organizations` | Create and auto-switch to new organization | Yes |
| `GET` | `/api/organizations/suggested` | List suggested organizations by email domain | Yes |
| `GET` | `/api/organizations/{orgId}` | Fetch details of a specific organization | Yes |
| `PUT` | `/api/organizations/{orgId}` | Update organization settings | Yes |
| `DELETE`| `/api/organizations/{orgId}` | Delete organization | Yes |
| `POST` | `/api/organizations/{orgId}/switch`| Switch user's active organization | Yes |
| `POST` | `/api/organizations/{orgId}/join` | Submit join request / join organization | Yes |

### Members & Invitations (Organizations)
| Method | Endpoint | Description | Auth Required |
|:---|:---|:---|:---:|
| `GET` | `/api/organizations/{orgId}/join-requests` | List pending join requests (Admin only) | Yes |
| `POST` | `/api/join-requests/{requestId}/approve` | Approve a join request (Admin only) | Yes |
| `POST` | `/api/join-requests/{requestId}/reject` | Reject a join request (Admin only) | Yes |
| `GET` | `/api/organizations/{orgId}/members` | List members of the organization | Yes |
| `PUT` | `/api/organizations/{orgId}/members/{userId}`| Update member role in organization | Yes |
| `DELETE`| `/api/organizations/{orgId}/members/{userId}`| Remove member from organization | Yes |
| `GET` | `/api/organizations/{orgId}/invitations` | List sent invitations (Admin only) | Yes |
| `POST` | `/api/organizations/{orgId}/invitations` | Invite a new member by email (Admin only) | Yes |
| `DELETE`| `/api/organizations/{orgId}/invitations/{invId}`| Revoke a pending invitation | Yes |
| `GET` | `/api/invitations/{token}` | Show invitation details | No |
| `POST` | `/api/invitations/{token}/accept` | Accept an invitation | No |

### Projects
| Method | Endpoint | Description | Auth Required |
|:---|:---|:---|:---:|
| `GET` | `/api/projects` | List projects in active organization | Yes |
| `POST` | `/api/projects` | Create a new project | Yes |
| `GET` | `/api/projects/{projectId}` | Show specific project details | Yes |
| `PUT` | `/api/projects/{projectId}` | Update project info | Yes |
| `DELETE`| `/api/projects/{projectId}` | Delete project | Yes |

### Categories
| Method | Endpoint | Description | Auth Required |
|:---|:---|:---|:---:|
| `GET` | `/api/projects/{projectId}/categories` | List project categories | Yes |
| `POST` | `/api/projects/{projectId}/categories` | Create a category and define schema | Yes |
| `GET` | `/api/projects/{projectId}/categories/{catId}`| Show category details | Yes |
| `PUT` | `/api/projects/{projectId}/categories/{catId}`| Update category schema & info | Yes |
| `DELETE`| `/api/projects/{projectId}/categories/{catId}`| Delete category | Yes |

### Assets
| Method | Endpoint | Description | Auth Required |
|:---|:---|:---|:---:|
| `GET` | `/api/projects/{projectId}/assets` | List project assets (supports search/filter) | Yes |
| `POST` | `/api/projects/{projectId}/assets` | Create a new asset under a category | Yes |
| `GET` | `/api/projects/{projectId}/assets/{assetId}`| Show asset details and dynamic values | Yes |
| `PUT` | `/api/projects/{projectId}/assets/{assetId}`| Update asset barcode / dynamic values | Yes |
| `DELETE`| `/api/projects/{projectId}/assets/{assetId}`| Delete asset | Yes |
| `POST` | `/api/projects/{projectId}/assets/import` | Bulk import assets via CSV or JSON | Yes |

### Dashboard & Notifications
| Method | Endpoint | Description | Auth Required |
|:---|:---|:---|:---:|
| `GET` | `/api/dashboard` | Fetch dashboard stats and activity feeds | Yes |
| `GET` | `/api/notifications` | Fetch user notifications | Yes |
| `POST` | `/api/notifications/read-all` | Mark all notifications as read | Yes |
| `POST` | `/api/notifications/{id}/read` | Mark a specific notification as read | Yes |
| `DELETE`| `/api/notifications/{id}` | Delete notification | Yes |
| `GET` | `/api/projects/{projectId}/activities` | List audit activities for project | Yes |
| `GET` | `/api/projects/{projectId}/activities/{actId}` | Fetch details of a specific activity log | Yes |

---

## 📄 License
This application is open-source software licensed under the [MIT license](LICENSE).
