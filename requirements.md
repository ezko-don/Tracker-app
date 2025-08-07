Software Requirements Specification (SRS)
1. System Overview
The Request Tracker and Ticketing System is a web-based application built with Laravel (PHP) and MySQL. It allows users to submit support/design/service requests through structured forms. Each request is assigned a unique ticket number and is tracked through submission, revision, and resolution. All communication happens through email notifications, and each ticket allows up to three revisions.

2. Stakeholders
Role	Description
End User	Submits requests through a form. Receives ticket updates via email.
Admin	Manages tickets, assigns them to agents, tracks revisions, and closes tickets.
Agent	Works on the ticket, updates statuses, communicates with users.
System	Sends automated email notifications and tracks ticket revision counts.

3. Functional Requirements
3.1 User Management
Registration and login (optional: Laravel Breeze/Fortify).

Role-based access control:

Admin

Agent

User

3.2 Request Form
A frontend form where users can:

Select request category (design, support, IT, etc.)

Input description

Upload files (e.g., screenshots, documents)

Form validation (required fields, file types, max size)

3.3 Ticket Creation
Upon form submission:

A unique ticket number is generated.

Ticket status is set to Open.

An email is sent to the user and admin.

Ticket is saved in the database with all metadata.

3.4 Ticket Lifecycle
Status Workflow:

Open → In Progress → Awaiting Revision → Closed

Allowed Actions:

User can request up to 3 revisions.

Agent/Admin can update ticket status.

User can view ticket and status in portal.

After 3 revisions, no further updates allowed by user.

3.5 Revisions
Revisions can be submitted via a form (linked in ticket email).

Revision count is stored and limited to 3.

On each revision:

Status changes to Awaiting Revision

Agent notified via email

Revision comment and file (if any) are saved

3.6 Email Notifications
Laravel Mail (SMTP, e.g., Gmail or Mailgun)

Email events:

New ticket created

Ticket assigned

Revision submitted

Ticket status changed

Ticket closed

3.7 Admin Dashboard
View all tickets (filter by status, category, agent)

Assign ticket to agent

See revision count

Export ticket data (CSV/PDF)

Manage users & roles

3.8 Agent Dashboard
View assigned tickets

Update ticket progress/status

Reply to revisions

Add internal notes

4. Non-Functional Requirements
Requirement	Details
Performance	Should support 100 concurrent users.
Security	CSRF protection, validation, role-based access, email verification.
Backup	Daily database backups recommended.
Scalability	Designed with modular Laravel structure for future API/mobile integration.
Usability	Mobile responsive, clean UI.
Maintainability	Follows Laravel best practices (MVC, Services, Repositories).

5. Database Schema (Simplified)
Tables:
users (id, name, email, role)

tickets (id, user_id, title, category, status, revision_count)

ticket_revisions (id, ticket_id, comment, file, created_at)

ticket_assignments (ticket_id, agent_id)

emails_log (id, ticket_id, type, sent_at)

6. Technology Stack
Layer	Technology
Backend	Laravel 11 (PHP 8+)
Frontend	Blade / Vue.js (optional)
Database	MySQL
Mail Service	Laravel Mail (SMTP / Mailgun / Gmail)
Auth	Laravel Breeze / Fortify
Hosting	cPanel or VPS (PHP 8+, MySQL, SMTP enabled)

7. User Interface (Basic Pages)
Page	Access
Request Form	Public
User Dashboard (My Tickets)	Authenticated Users
Admin Dashboard	Admin only
Agent Dashboard	Agent only
Ticket Details Page	All roles (own tickets only for users)

8. Constraints and Assumptions
Users must provide valid emails for communication.

Max 3 revisions per ticket—enforced both frontend and backend.

System requires SMTP credentials to send emails.

Upload file size capped at 5MB per request.

Revisions do not reset after admin/agent edits.

9. Future Enhancements (Optional)
In-app chat/messaging

REST API for external integrations

Analytics dashboard (time to resolution, most frequent categories)

Feedback/rating after ticket closure
Laravel Ticketing & Request-Tracking System
Development Requirements Document (DRD)
Version 1.0 – 05 Aug 2025
Purpose & Scope
Build a lightweight, email-centric ticket tracker that lets external customers and internal staff open, update, escalate and close tickets entirely through email while optionally using a web dashboard for visibility. The system enforces a maximum of three (3) ticket revisions (i.e. three discrete “edits” of the request body or attributes from the customer side). All notifications, status changes and file attachments are delivered via email threads.
Definitions
• Ticket – a service request or support issue identified by a unique #ID.
• Revision – a non-comment edit to the original request (subject, body, priority, category).
• Thread – the chronological list of emails under one ticket.
• Customer – external end-user who opens tickets.
• Agent – internal staff member who resolves tickets.
• System – the Laravel application.
Functional Requirements
3.1 Ticket Life-Cycle
ID | Requirement
TL-1 | Ticket can be created by ① web form ② incoming email.
TL-2 | State machine: OPEN → IN-PROGRESS → WAITING-CUSTOMER → RESOLVED → CLOSED.
TL-3 | Customer may revise ticket only while OPEN or WAITING-CUSTOMER and ≤3 times.
TL-4 | Agent may change any attribute at any time; revisions counter is untouched.
TL-5 | After three revisions, customer may still comment but not edit core fields (UI disabled, email parser ignores edit commands).
3.2 Email Interface
EM-1 | Inbound: Parse “Reply-To” or subject tag [#TID-12345] and append to ticket thread.
EM-2 | Outbound: Send HTML+plain text emails on every state change or new message.
EM-3 | Commands:
  • !priority high – agent only
  • !attach – accepts inline attachments up to 10 MB.
EM-4 | Auto-responder on ticket creation: “Ticket #12345 accepted. Reply above this line…”.
3.3 Access Control
AC-1 | Roles: Customer, Agent, Admin.
AC-2 | Laravel Gates/Policies enforce per-role actions (view, update, delete).
AC-3 | Customers see only their tickets; agents see assigned queues; admins see all.
3.4 Attachments
AT-1 | Store on S3 or local disk via Laravel Storage.
AT-2 | Virus scan via ClamAV before save.
AT-3 | Each attachment linked to ticket and to the thread entry.
3.5 Reporting
RP-1 | Metrics: average resolution time, SLA breach count, revision histogram.
RP-2 | Export CSV or JSON for BI tools.
Non-Functional Requirements
NF-1 | Scalability: 5 000 concurrent tickets, 50 000 new tickets/month.
NF-2 | Security: OWASP Top-10 hardened, CSRF tokens, rate-limiting, TOTP 2FA for agents.
NF-3 | Availability: 99.5 % uptime, planned deployments via Laravel Envoyer.
NF-4 | Performance: page load < 1.5 s P95, email round-trip < 30 s.
NF-5 | GDPR compliance: soft-delete, data export on request, retention 12 months.
Tech Stack & Architecture
• Laravel 11 (PHP 8.3)
• MySQL 8.0 – utf8mb4_0900_ai_ci
• Redis for queues & cache
• Mailgun / AWS SES for SMTP & inbound webhook
• Horizon for queue workers
• Laravel Sanctum for API tokens
• Laravel Livewire or Inertia for dashboard (to be decided in sprint 0)
• Docker & Sail for local dev
Database Schema (core tables)
tickets
id (PK) | uuid | subject | body | state | priority | category | customer_id | agent_id | revision_count (tinyint) | created_at | updated_at | closed_at
ticket_revisions
id | ticket_id | subject | body | meta (JSON delta) | created_at
ticket_threads
id | ticket_id | sender_email | body_html | body_text | is_internal | created_at
attachments
id | uuid | filename | mime | size | path | attachable_type | attachable_id
users
id | name | email | role | password_hash | created_at
API & Events (for extensibility)
POST /api/tickets – create (auth via Sanctum token)
PATCH /api/tickets/{id}/revise – customer revision (enforces ≤3)
PATCH /api/tickets/{id}/assign – agent
GET /api/tickets/{id} – with threads and attachments
Events: TicketCreated, TicketRevised, TicketResolved, AttachmentUploaded.
Email Parsing Flow
Inbound POST route /webhooks/mailgun →
Verify signature
Extract subject tag [#TID-12345] or In-Reply-To header
If tag exists → append thread
Else create new ticket → send confirmation email
If body contains !close, !priority, etc., run command parser.
Revision Enforcement Algorithm
On CustomerRevisionRequest:
if ticket.revision_count ≥ 3 → abort(403, “Revision limit exceeded”).
else
 ticket.revision_count++
 save old subject/body into ticket_revisions as JSON delta
 update ticket row.
SLA & Escalation Rules
SLA-1 | First response 4 h business hours.
SLA-2 | If no agent reply within 4 h → auto-email manager.
SLA-3 | If ticket in WAITING-CUSTOMER > 48 h → auto-close with warning.
Testing Strategy
Unit: Policies, RevisionCounterService, EmailParser.
Feature: Ticket CRUD, email round-trip, attachment upload.
Browser: Cypress – agent dashboard flows.
Load: Laravel Dusk + k6 – 1 000 concurrent email webhooks.
Deployment & CI/CD
• GitHub Actions → run PHPUnit, Pint, Psalm.
• Deploy to staging via Laravel Forge; promote to prod with Envoyer blue-green.
• .env keys: MAILGUN_SECRET, AWS_S3_KEY, REDIS_URL.
• Backup: nightly mysqldump to S3, 30-day retention.
Future Enhancements (out of scope for MVP)
• AI subject categorization
• Customer satisfaction email survey
• Knowledge-base search before ticket creation
• Slack / Teams notifications
Sign-Off
Product Owner: ___________________  Date: __________
Tech Lead: _______________________  Date: __________
Copy
Share
Add request forms for media and design
Edit
Copy
Laravel Ticketing & Request-Tracking System
ADDENDUM – Media & Design Request Forms
Version 1.1 – 05 Aug 2025
(Amends sections 3, 5, 6, 8, 10 of the original DRD)
A. Purpose
Introduce two new ticket types—“Media Request” and “Design Request”—each with its own e-form, validation rules, and email template while still respecting the three-revision limit and email-centric workflow.
B. Functional Amendments
B-1 Ticket Type Field
Add ticket_type ENUM('GENERAL','MEDIA','DESIGN') DEFAULT 'GENERAL' to tickets table.
B-2 Media Request Form (Customer-facing)
Fields
• Campaign / Project Name (text, 120 chars)
• Required Asset(s) (multi-select: Video, Photo, GIF, Audio, Live-stream, Other)
• Usage Platform (multi-select: Instagram, TikTok, Facebook, YouTube, Website, Print, Other)
• Dimensions / Specs (textarea)
• Aspect Ratio (dropdown)
• Duration (seconds, integer)
• Brand Guidelines URL (nullable URL)
• Mandatory Elements (file upload: brand kit, logo, etc.) ≤ 30 MB
• Deadline (date, must be ≥ 3 business days out)
• Budget (decimal, optional)
• Additional Notes
B-3 Design Request Form (Customer-facing)
Fields
• Deliverable Type (single-select: Logo, Flyer, Banner, Infographic, UI Mock-up, Slide-deck, Other)
• Size / Format (dropdown + free text)
• Style Guide Reference (file upload)
• Color Palette (text or JSON)
• Copy / Text Content (textarea)
• Stock Image License Needed (boolean)
• Deadline (date)
• Priority Override (dropdown: Standard / Rush)
• Additional Notes
B-4 Validation Rules
• All dates validated against business calendar (Mon–Fri 09-17).
• File types: jpg, png, svg, pdf, zip, psd, ai, mp4, mov, wav, mp3.
• MIME check on server; virus scan via ClamAV.
• dimensions and duration fields integer only for MEDIA type.
B-5 Email Templates
• emails/tickets/media_created.blade.php
• emails/tickets/design_created.blade.php
Dynamic subject: [MEDIA #TID-12345] New request for Instagram Reels
Inline summary table of key fields.
B-6 Revision Handling
• A change to any of the form fields counts as one revision (same counter).
• Editable fields list per type stored in ticket_revisions.meta->changed_fields (JSON array).
• After 3 revisions the “Edit Request” button is replaced with text: “Limit reached; add comments by replying to this email.”
B-7 Agent View Enhancements
• Ticket detail page now renders custom form answers in a dedicated card.
• Media/Design tasks auto-assigned to queues media-team and design-team using Laravel Horizon job.
C. Database Schema Additions
media_requests (1-to-1 with tickets where type=‘MEDIA’)
id | ticket_id | campaign_name | assets_json | platforms_json | dimensions | aspect_ratio | duration | guidelines_url | deadline | budget | created_at
design_requests (1-to-1 with tickets where type=‘DESIGN’)
id | ticket_id | deliverable_type | size_format | style_guide_path | color_palette_json | copy_text | stock_license_needed | deadline | priority_override | created_at
No change to ticket_revisions; it already stores delta JSON.
D. API Endpoints (new)
POST /api/tickets/media
POST /api/tickets/design
Validation handled by FormRequest classes: StoreMediaRequest, StoreDesignRequest.
E. SLA Overrides
• Rush priority in DESIGN requests reduces first-response SLA from 4 h to 1 h.
• MEDIA live-stream requests reduce SLA to 30 minutes and trigger SMS via Twilio (future phase).
F. Security & Compliance
• All uploaded files scanned; quarantine folder outside webroot.
• Retain copies of brand guidelines for 12 months, then auto-purge (GDPR schedule).
G. Testing Additions
Feature tests:
• MediaTicketTest::test_max_three_revisions_includes_asset_change()
• DesignTicketTest::test_rush_flag_lowers_sla()
Browser tests:
• Cypress – customer can select multi-select options and see confirmation email.
H. Deployment Notes
• Migration files: 2025_08_05_120000_create_media_requests_table.php, 2025_08_05_120001_create_design_requests_table.php.
• Seeders for new ticket_type enum values.
• Update .env.example with additional allowed MIME types.
