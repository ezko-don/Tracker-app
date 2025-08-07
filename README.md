# Laravel Ticketing & Request-Tracking System

A comprehensive Laravel-based ticketing system with email-centric workflow, role-based access control, and specialized forms for media and design requests.

## Features

### Core Functionality
- **Email-Centric Workflow**: Create tickets via email, reply to tickets via email
- **Role-Based Access Control**: Customer, Agent, Admin roles with appropriate permissions
- **Ticket Lifecycle Management**: OPEN → IN_PROGRESS → WAITING_CUSTOMER → RESOLVED → CLOSED
- **Revision Limits**: Maximum 3 customer revisions per ticket
- **SLA Enforcement**: Automatic escalation, warnings, and auto-close functionality

### Specialized Request Types
- **General Tickets**: Standard support requests
- **Media Requests**: Campaign-specific media with assets, platforms, and deadlines
- **Design Requests**: Design deliverables with style guides, color palettes, and rush priority

### Advanced Features
- **File Upload & Virus Scanning**: Secure file handling with ClamAV integration
- **Email Parsing**: Inbound email processing with command support (!priority, !close, !assign)
- **Reporting & Analytics**: Resolution time metrics, SLA breach tracking, revision histograms
- **API Endpoints**: RESTful API with Sanctum authentication
- **Real-time Notifications**: Email notifications for all ticket events

## Tech Stack

- **Backend**: Laravel 11, PHP 8.2+
- **Frontend**: Inertia.js with React
- **Database**: MySQL 8.0
- **Cache/Queue**: Redis
- **Email**: Mailgun or AWS SES
- **Storage**: Local or S3
- **Authentication**: Laravel Sanctum

## Installation

### Prerequisites
- PHP 8.2 or higher
- Composer
- Node.js & NPM
- MySQL 8.0
- Redis (optional, for production)

### Setup Steps

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd tracker-app
   ```

2. **Install PHP dependencies**
   ```bash
   composer install
   ```

3. **Install Node.js dependencies**
   ```bash
   npm install
   ```

4. **Environment configuration**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

5. **Configure database**
   Update `.env` with your database credentials:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=tracker_app
   DB_USERNAME=root
   DB_PASSWORD=your_password
   ```

6. **Run migrations**
   ```bash
   php artisan migrate
   ```

7. **Seed the database** (optional)
   ```bash
   php artisan db:seed
   ```

8. **Build frontend assets**
   ```bash
   npm run build
   # or for development
   npm run dev
   ```

9. **Start the application**
   ```bash
   php artisan serve
   ```

## Configuration

### Email Setup

#### Mailgun (Recommended for Production)
```env
MAIL_MAILER=mailgun
MAILGUN_DOMAIN=your-domain.mailgun.org
MAILGUN_SECRET=your-secret-key
MAILGUN_WEBHOOK_SIGNING_KEY=your-webhook-key
MAIL_FROM_ADDRESS=support@yourdomain.com
```

#### AWS SES (Alternative)
```env
MAIL_MAILER=ses
AWS_ACCESS_KEY_ID=your-access-key
AWS_SECRET_ACCESS_KEY=your-secret-key
AWS_DEFAULT_REGION=us-east-1
MAIL_FROM_ADDRESS=support@yourdomain.com
```

### File Upload Configuration
```env
MAX_UPLOAD_SIZE=10240
ALLOWED_MIME_TYPES="image/jpeg,image/png,image/gif,application/pdf,text/plain"
```

### SLA Configuration
```env
DEFAULT_FIRST_RESPONSE_SLA=4
DEFAULT_RESOLUTION_SLA=24
RUSH_RESOLUTION_SLA=4
AUTO_CLOSE_HOURS=48
```

### Virus Scanning (ClamAV)
```env
CLAMAV_ENABLED=true
CLAMAV_HOST=127.0.0.1
CLAMAV_PORT=3310
```

## Usage

### Creating Tickets

#### Web Interface
1. Navigate to `/tickets/create`
2. Fill out the form with ticket details
3. Upload attachments if needed
4. Submit the ticket

#### Email
Send an email to your configured support address. The system will automatically create a ticket.

#### API
```bash
curl -X POST /api/v1/tickets \
  -H "Authorization: Bearer your-token" \
  -H "Content-Type: application/json" \
  -d '{
    "subject": "Test Ticket",
    "body": "Ticket description",
    "priority": "NORMAL",
    "category": "TECHNICAL"
  }'
```

### Media Requests
1. Navigate to `/media-requests/create`
2. Fill out campaign details, assets needed, platforms
3. Set deadline and budget
4. Submit the request

### Design Requests
1. Navigate to `/design-requests/create`
2. Specify deliverable type and format
3. Upload style guide (optional)
4. Set color palette and copy requirements
5. Choose rush priority if needed

### Email Commands
Reply to ticket emails with these commands:
- `!priority HIGH` - Change ticket priority
- `!close` - Close the ticket
- `!assign agent@example.com` - Assign to specific agent

## API Documentation

### Authentication
All API endpoints require Sanctum token authentication:
```bash
Authorization: Bearer your-token
```

### Endpoints

#### Tickets
- `GET /api/v1/tickets` - List tickets
- `POST /api/v1/tickets` - Create ticket
- `GET /api/v1/tickets/{id}` - Get ticket details
- `PUT /api/v1/tickets/{id}` - Update ticket
- `DELETE /api/v1/tickets/{id}` - Delete ticket

#### Media Requests
- `GET /api/v1/media-requests` - List media requests
- `POST /api/v1/media-requests` - Create media request
- `GET /api/v1/media-requests/{id}` - Get media request details

#### Design Requests
- `GET /api/v1/design-requests` - List design requests
- `POST /api/v1/design-requests` - Create design request
- `GET /api/v1/design-requests/{id}` - Get design request details

## Scheduled Tasks

Add to your crontab or task scheduler:

```bash
# SLA enforcement (every 15 minutes)
*/15 * * * * cd /path/to/project && php artisan tickets:enforce-sla

# Queue processing (if using queues)
* * * * * cd /path/to/project && php artisan queue:work --stop-when-empty
```

## Deployment

### Production Checklist
1. Set `APP_ENV=production` and `APP_DEBUG=false`
2. Configure proper database credentials
3. Set up Redis for caching and queues
4. Configure email service (Mailgun/SES)
5. Set up file storage (S3 recommended)
6. Configure virus scanning (ClamAV)
7. Set up SSL certificates
8. Configure web server (Apache/Nginx)
9. Set up monitoring and logging

### Queue Workers
For production, run queue workers:
```bash
php artisan horizon
# or
php artisan queue:work --daemon
```

### Webhook Setup
Configure webhooks in your email service:
- Mailgun: Point to `/webhooks/mailgun`
- AWS SES: Point to `/webhooks/ses`

## Security

### File Upload Security
- All uploads are scanned for viruses
- File types are restricted via MIME type validation
- Files are stored outside the web root
- Download access is controlled via authorization

### Email Security
- Webhook signatures are verified
- Auto-replies are filtered out
- Email headers are sanitized

### Access Control
- Role-based permissions via Laravel Policies
- API rate limiting
- CSRF protection for web routes

## Monitoring & Logging

### Available Logs
- Ticket creation/updates
- Email processing
- SLA enforcement
- File uploads/downloads
- API requests

### Metrics Available
- Resolution time statistics
- SLA breach reports
- Revision histograms
- Agent workload distribution

## Troubleshooting

### Common Issues

#### Emails not processing
- Check webhook configuration
- Verify email service credentials
- Check logs for parsing errors

#### File uploads failing
- Verify upload size limits
- Check file permissions
- Ensure virus scanner is running

#### SLA enforcement not working
- Verify cron job is running
- Check for errors in logs
- Ensure timezone is configured correctly

### Debug Commands
```bash
# Test SLA enforcement
php artisan tickets:enforce-sla --dry-run --verbose

# Check queue status
php artisan queue:work --once

# Test email webhook
curl -X GET /webhooks/test
```

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Add tests for new functionality
5. Submit a pull request

## License

This project is licensed under the MIT License.

## Support

For support and questions:
- Create an issue in the repository
- Email: support@yourdomain.com
- Documentation: [Link to docs]
