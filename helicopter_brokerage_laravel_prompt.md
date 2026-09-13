# Helicopter Brokerage Startup Platform — Development Prompt

Act as a **Senior Laravel Architect, Full-Stack Developer, Database Architect, UI/UX Designer, and Aviation Marketplace Product Engineer**.

I want to build an **AI-ready Helicopter Brokerage & Charter Marketplace** for India.

The platform will NOT initially own or operate helicopters. It will work as a **brokerage/marketplace connecting customers with verified helicopter operators**.

The initial objective is to build an MVP that allows customers to request helicopter charters, allows our operations team to find suitable operators/aircraft, collect operator quotations, add brokerage margins, send professional quotations to customers, accept payments, and manage the complete booking lifecycle.

The architecture must be modular and API-ready so that a Next.js frontend, NestJS services, mobile applications, operator APIs, and Agentic AI services can be introduced later without rebuilding the entire system.

---

## 1. Core Technology Stack

Use:

- PHP 8.3+
- Laravel — latest stable compatible version
- MySQL 8+
- Blade initially for frontend/admin
- Bootstrap 5 or Tailwind CSS
- Laravel authentication
- Laravel REST APIs
- Laravel Queue
- Laravel Scheduler
- Laravel Events / Listeners
- Laravel Notifications
- Laravel Mail
- Redis optional initially
- Docker-ready architecture
- Git
- Nginx/Apache compatible
- Shared-hosting compatible for MVP where practical

External integrations should be abstracted behind service classes/interfaces.

Future integrations may include:

- OpenAI API
- WhatsApp Business API
- Razorpay/payment gateway
- Email providers
- SMS
- Maps/geolocation
- Cloud storage such as AWS S3

Do not tightly couple business logic to any external vendor.

---

## 2. Application Roles

Implement role-based access control.

Roles:

### Super Admin
Full system access.

### Admin
Manage general operations.

### Operations Team
Manage:
- charter enquiries
- operators
- aircraft
- availability
- operator quotations
- customer quotations
- bookings
- flight operations

### Sales Team
Manage:
- leads
- customers
- quotations
- follow-ups
- corporate accounts

### Accounts Team
Manage:
- payments
- invoices
- refunds
- commissions
- operator payments

### Operator
Future/operator-portal role allowing helicopter operators to manage:
- aircraft
- availability
- quotations
- documents
- bookings

### Customer
Future customer login allowing customers to manage:
- enquiries
- quotations
- bookings
- payments
- documents

Create permissions separately instead of checking role names directly throughout the code.

---

## 3. Customer Charter Request

The most important frontend feature is:

### GET HELICOPTER QUOTE

Customer should be able to submit a charter enquiry.

Capture:

- Customer name
- Email
- Phone
- WhatsApp number
- Customer type
- Individual
- Corporate
- Travel Agent
- Wedding Planner
- Other

Trip information:

- Trip type
- One Way
- Round Trip
- Multi City

Capture:

- Origin
- Destination
- Departure date
- Preferred departure time
- Return date
- Return time
- Number of adults
- Number of children
- Number of infants
- Total passengers
- Approximate baggage
- Purpose

Purpose options:

- Business
- Leisure
- Wedding
- Pilgrimage
- Corporate
- Film/Photography
- Industrial Visit
- Medical
- Other

Additional requirements:

- Preferred helicopter type
- Budget
- Hotel required
- Luxury car required
- Ground transportation required
- Special assistance
- Notes

After submission generate a unique:

`HCR-2026-000001`

Send confirmation to customer and notify operations.

---

## 4. Customer Management / CRM

Create customer management.

Store:

- customer_id
- customer_type
- title
- first_name
- last_name
- company
- email
- phone
- WhatsApp
- address
- city
- state
- country
- GST number
- notes
- lead source
- assigned sales person
- created_at
- updated_at

Customer profile should show:

- enquiries
- quotations
- bookings
- payments
- invoices
- communications
- notes
- documents

---

## 5. Corporate Accounts

Create corporate account management.

Fields:

- company name
- contact person
- email
- phone
- GST
- billing address
- credit terms
- account manager
- membership type
- negotiated markup/commission
- payment terms
- status

Future membership tiers should be supported:

- Silver
- Gold
- Platinum
- Enterprise

Do not hard-code commercial rules around these names.

---

## 6. Helicopter Operator Management

Create operator/supplier management.

Fields:

- operator_id
- company name
- legal name
- contact person
- phone
- WhatsApp
- email
- website
- address
- city
- state
- country
- GST number
- aviation approval/reference details
- insurance information
- base airport/helipad
- operating regions
- emergency contact
- payment terms
- cancellation policy
- notes
- status

Statuses:

- Pending Verification
- Verified
- Suspended
- Inactive

Admin should be able to upload operator documents.

Never automatically treat an operator as verified merely because documents were uploaded.

---

## 7. Aircraft Management

Each operator can have multiple aircraft.

Create aircraft master.

Fields:

- aircraft_id
- operator_id
- registration_number
- manufacturer
- model
- aircraft_type
- passenger_capacity
- crew_capacity
- base_location
- range
- cruise_speed
- baggage_capacity
- year
- description
- images
- status

Aircraft model values should come from configurable master data rather than hard-coded application logic.

---

## 8. Aircraft Commercial Rates

Allow operators/admin to maintain commercial rates.

Possible fields:

- hourly flying rate
- minimum billing hours
- positioning/ferry rate
- waiting charges
- overnight charges
- crew charges
- landing charges
- parking charges
- handling charges
- taxes
- other charges

Do NOT assume every operator uses the same pricing structure.

Create flexible rate components.

---

## 9. Aircraft Availability

Create aircraft availability calendar.

Statuses:

- Available
- Tentative
- Booked
- Maintenance
- Unavailable

Fields:

- aircraft_id
- date
- start_time
- end_time
- status
- location
- notes

Operations team should be able to check potential aircraft availability while processing an enquiry.

Availability shown internally must not be treated as final flight confirmation unless confirmed by the operator.

---

## 10. Airports & Helipads

Create location management.

Location types:

- Airport
- Helipad
- Private Landing Site
- Temporary Landing Site
- Other

Fields:

- location_id
- name
- code
- city
- state
- country
- latitude
- longitude
- location_type
- landing_permission_required
- operating_hours
- notes
- status

---

## 11. Charter Request Management

Admin dashboard should show incoming charter requests.

Statuses:

- New
- Reviewing
- Operator Search
- Awaiting Operator Quote
- Quote Received
- Customer Quote Sent
- Negotiation
- Accepted
- Payment Pending
- Confirmed
- Completed
- Cancelled
- Lost

Allow status history to be tracked.

Never overwrite history.

---

## 12. Aircraft Matching

When operations opens a charter request, show suitable aircraft based on:

- passenger capacity
- origin
- destination
- aircraft base
- availability
- route feasibility data
- operator region
- customer preferences

Initially this can be rule-based.

Design it so an AI matching engine can replace/augment it later.

---

## 13. Operator Quote Request

Operations should select one or multiple operators.

Create:

### REQUEST OPERATOR QUOTE

Send request through:

- Email
- WhatsApp where integrated

Include:

- request ID
- origin
- destination
- date
- departure time
- return details
- passengers
- baggage
- special requirements

Operator responses should be recordable manually initially.

Future operator portal/API integration should be supported.

---

## 14. Operator Quotation

Store operator quotation separately from customer quotation.

Fields:

- operator_quote_id
- charter_request_id
- operator_id
- aircraft_id
- quote_reference
- base flight cost
- positioning charges
- waiting charges
- landing charges
- parking
- crew charges
- handling
- taxes
- other charges
- total operator cost
- validity
- cancellation terms
- notes

Allow quotation documents to be uploaded.

---

## 15. Brokerage Pricing Engine

Create a pricing engine.

Customer selling price may include:

Operator Cost  
+ Broker Percentage Margin  
OR Fixed Brokerage Fee  
+ Service Fee  
+ Additional Services  
+ Applicable Taxes

The pricing model must be configurable.

Allow authorized users to override calculated prices with audit logging.

Do not hard-code any margin percentage.

---

## 16. Customer Quotation

Generate professional customer quotations.

Quotation number example:

`HQ-2026-000001`

Quotation should include:

- company branding
- customer
- route
- date/time
- aircraft
- passenger capacity
- itinerary
- flight information
- inclusions
- exclusions
- pricing
- taxes
- payment terms
- cancellation terms
- validity
- important notes

Allow:

- PDF generation
- email
- WhatsApp sharing
- download
- revision/version management

Do NOT expose:

- operator purchase price
- internal brokerage margin
- internal notes

to the customer.

---

## 17. Multiple Quote Options

Allow multiple options for one customer request.

Customer should be able to choose one option.

---

## 18. Booking Management

After customer accepts quotation, create booking.

Booking number example:

`HB-2026-000001`

Booking should contain:

- customer
- operator
- aircraft
- route
- passenger information
- departure
- return
- operator quotation
- customer quotation
- total amount
- paid amount
- outstanding amount
- booking status

Statuses:

- Pending
- Awaiting Payment
- Awaiting Operator Confirmation
- Confirmed
- In Operation
- Completed
- Cancelled
- Refunded

---

## 19. Operator Confirmation

A booking must NOT become finally confirmed simply because the customer has paid.

Required workflow:

Customer Accepts  
↓  
Payment  
↓  
Operator Confirmation  
↓  
Final Booking Confirmation  
↓  
Flight Documentation

Track who confirmed the operator booking and when.

---

## 20. Passenger Management

Capture passenger information.

Fields:

- full name
- age
- gender where operationally required
- passenger category
- approximate weight where operationally required
- baggage
- nationality where required
- special requirements

Avoid collecting unnecessary sensitive documents or information.

Implement appropriate privacy/security controls.

---

## 21. Payment Management

Create payment module.

Support future integration with Razorpay or another suitable gateway.

Payment methods:

- Online
- Bank Transfer
- UPI
- Credit Card
- Other

Track:

- booking amount
- deposit
- balance
- payment date
- transaction ID
- payment status
- refund

Statuses:

- Pending
- Partial
- Paid
- Failed
- Refunded
- Partially Refunded

Never store raw card details.

---

## 22. Invoice Management

Generate:

- Proforma Invoice
- Tax Invoice
- Credit Note where required

Tax calculations must be configurable because actual treatment should be finalized with the company's CA/tax adviser.

---

## 23. Operator Payment

Track payments payable to operators.

Track internal:

- Revenue
- Gross Margin
- Operator Cost
- Customer Revenue

Do not expose this module to customers.

---

## 24. Cancellation & Refund

Create cancellation workflow.

Store:

- cancellation request
- requested by
- reason
- operator cancellation charge
- company cancellation/service charge
- refundable amount
- refund status
- refund transaction
- notes

Maintain complete audit history.

---

## 25. Additional Travel Services

Support optional services:

- Hotels
- Luxury Cars
- Airport Transfers
- Ground Transportation
- Guides
- Tours
- Activities
- Security
- Photography
- Wedding Services
- Concierge Services

Additional services should be attachable to quotation and booking.

---

## 26. Wedding Helicopter Module

Support:

- Groom Entry
- Bride Entry
- Guest Transportation
- VIP Transportation
- Photography
- Videography
- Flower Decoration
- Venue Transfer

Allow wedding planners to become B2B partners.

---

## 27. Corporate Charter Module

Corporate customers should support:

- multiple travelers
- account manager
- negotiated commercial terms
- monthly billing
- credit limits
- booking history
- corporate reports
- cost center/reference number

---

## 28. Pilgrimage / Heli-Tourism

Allow packages to contain:

- helicopter
- hotel
- car
- transfer
- guide
- activities
- meals
- other services

Do not create functionality that assumes restricted pilgrimage tickets can be freely resold.

Support authorized/operator-confirmed inventory and manual approval.

---

## 29. CRM

Create simple CRM.

Lead statuses:

- New
- Contacted
- Qualified
- Quotation
- Negotiation
- Won
- Lost

Track:

- source
- assigned salesperson
- follow-up date
- notes
- communication
- conversion

---

## 30. Partner / Agent Management

Create B2B partner module.

Partners:

- Travel Agents
- Wedding Planners
- Hotels
- Event Companies
- Corporate Travel Companies

Track:

- partner
- leads
- bookings
- commission
- payable commission
- payment status

---

## 31. Communication Module

Create centralized communication logs.

Support:

- Email
- WhatsApp
- SMS in future
- Internal Notes

Relate communications to:

- customer
- enquiry
- quotation
- booking

---

## 32. WhatsApp Integration

Design service architecture for WhatsApp Business API.

Future messages:

- enquiry received
- quotation ready
- payment reminder
- booking confirmation
- flight reminder
- operator quote request

Use queue jobs for outgoing communication.

Do not place WhatsApp API logic directly inside controllers.

---

## 33. OpenAI / AI Integration

Create an AI service layer.

Example customer message:

> Need helicopter from Gurugram to Jaipur for 6 people on 15 October morning and return same evening.

AI should eventually convert this into structured data.

AI output must always be validated by Laravel before database insertion.

Never allow LLM output to directly execute SQL or update booking/payment records.

---

## 34. Future Agentic AI

Design interfaces/events that could later support:

Customer Agent  
↓  
Aircraft Matching Agent  
↓  
Operator Agent  
↓  
Pricing Agent  
↓  
Compliance Agent  
↓  
Travel Services Agent  
↓  
Booking Agent

The first version does NOT need fully autonomous agents.

Keep human approval available at every critical commercial/operational step.

---

## 35. Admin Dashboard

Dashboard should show:

- New enquiries
- Today's enquiries
- Quotes awaiting operator response
- Customer quotations
- Pending follow-ups
- Pending payments
- Upcoming flights
- Today's flights
- Completed bookings
- Cancelled bookings
- Monthly sales
- Gross booking value
- Brokerage revenue
- Gross margin
- Top routes
- Top operators
- Lead conversion

---

## 36. Search & Filters

Global search should support:

- Request ID
- Quote number
- Booking number
- Customer
- Phone
- Email
- Operator
- Aircraft registration

Add date/status filters throughout the admin.

---

## 37. Document Management

Support uploads for:

- operator documents
- aircraft documents
- operator quotation
- customer quotation
- invoices
- booking documents

Implement:

- private storage
- authorized downloads
- file type validation
- file size validation
- access control

Do not expose sensitive documents through public predictable URLs.

---

## 38. Audit Logging

Track:

- user
- action
- entity
- old value
- new value
- date/time
- IP where appropriate

Especially track:

- quotation price changes
- operator cost changes
- booking confirmation
- cancellations
- refunds
- payment changes
- operator verification

---

## 39. Security

Implement:

- CSRF protection
- XSS protection
- SQL injection prevention
- Laravel validation
- authentication
- authorization
- rate limiting
- secure password hashing
- secure file upload
- API authentication
- audit logs
- login throttling
- secure session handling

Use Laravel policies/gates for authorization.

Never trust frontend values for pricing, payment or permission decisions.

---

## 40. Database Design

Important tables may include:

- users
- roles
- permissions
- customers
- corporate_accounts
- operators
- operator_contacts
- operator_documents
- aircraft
- aircraft_types
- aircraft_documents
- aircraft_rates
- aircraft_availability
- locations
- routes
- charter_requests
- charter_request_segments
- operator_quote_requests
- operator_quotes
- operator_quote_items
- customer_quotes
- customer_quote_options
- customer_quote_items
- bookings
- booking_passengers
- booking_services
- payments
- refunds
- invoices
- operator_payments
- commissions
- partners
- crm_leads
- crm_followups
- communications
- documents
- status_histories
- audit_logs
- notifications

First analyze relationships and create an optimized schema.

Use:

- foreign keys
- indexes
- unique constraints
- timestamps
- soft deletes where appropriate

---

## 41. Coding Architecture

Use:

Controller  
↓  
Request Validation  
↓  
Service Layer  
↓  
Repository/Query Layer where beneficial  
↓  
Model

Use:

- Form Requests
- Services
- Policies
- Events
- Listeners
- Jobs
- Notifications
- DTOs where useful
- Enums
- Interfaces for external integrations

Keep controllers thin.

Do NOT put complex pricing or booking logic inside controllers.

---

## 42. API-First Architecture

Although Blade can be used initially, core business operations should be service/API-ready.

Future architecture:

Next.js  
↓  
Laravel REST API  
↓  
MySQL

Eventually:

Next.js  
↓  
API Gateway  
↓  
Laravel + NestJS AI Services  
↓  
MySQL/PostgreSQL + Redis

Avoid tightly coupling critical business rules to Blade views.

---

## 43. Shared Hosting Compatibility

The MVP should be capable of running on suitable PHP hosting initially.

Isolate functionality that may require:

- Redis
- queue workers
- WebSockets
- long-running processes
- Docker

For basic shared hosting, support database-backed queues/scheduled cron where practical.

---

## 44. Development Phases

### Phase 1 — Core MVP

Build:

1. Authentication
2. Roles/permissions
3. Customer management
4. Operator management
5. Aircraft management
6. Locations
7. Charter enquiry
8. Operator quotation
9. Customer quotation
10. Pricing/margin
11. Booking
12. Payment records
13. Basic CRM
14. Dashboard
15. Email notifications
16. Audit logs

### Phase 2

Add:

- WhatsApp
- online payment gateway
- invoices
- refunds
- corporate accounts
- partners
- travel services
- aircraft availability calendar
- operator portal

### Phase 3

Add:

- OpenAI
- natural-language enquiries
- intelligent aircraft matching
- automated operator requests
- quotation assistance
- AI customer concierge

### Phase 4

Add:

- Next.js frontend
- mobile application
- NestJS AI/microservices where justified
- real-time operator integrations
- advanced analytics
- Agentic AI workflows

---

## 45. UI Requirements

Create a modern premium aviation design.

The design should communicate:

- Luxury
- Trust
- Safety
- Aviation
- Professionalism

Customer website homepage should contain:

- Hero
- Private Charter
- Corporate Charter
- Wedding Helicopter
- Heli Tourism
- Pilgrimage
- Film & Photography
- Industrial Charter
- Aircraft
- Destinations
- How It Works
- Safety & Operator Verification
- Corporate Accounts
- Contact

Hero text:

> Charter a Helicopter Anywhere in India

Primary CTA:

> Get Helicopter Quote

Use fully responsive design.

---

## 46. Customer Workflow

Customer  
↓  
Get Helicopter Quote  
↓  
Charter Request  
↓  
Operations Review  
↓  
Aircraft/Operator Matching  
↓  
Operator Quote Request  
↓  
Operator Quote  
↓  
Internal Pricing  
↓  
Customer Quotation  
↓  
Customer Accepts  
↓  
Payment  
↓  
Operator Confirmation  
↓  
Final Booking Confirmation  
↓  
Flight  
↓  
Completed

This workflow is the core of the system.

---

## 47. Critical Business Rules

1. Never expose operator purchase cost to customers.
2. Never expose internal brokerage margin.
3. Never mark a flight confirmed without required operator confirmation.
4. Customer payment does not automatically mean flight confirmation.
5. Keep quotation revisions.
6. Maintain status history.
7. Maintain financial audit history.
8. Never permanently overwrite important pricing records.
9. Validate aircraft passenger capacity.
10. Treat aircraft availability as tentative until operator confirmation.
11. External AI output must always be validated.
12. Pricing rules must be configurable.
13. Taxes must be configurable.
14. Operator verification must require authorized internal action.
15. Use database transactions for critical booking/payment operations.

---

## 48. Initial Hosting Strategy

Initially support:

Laravel  
+ MySQL  
+ Shared Hosting / Managed PHP Hosting

to minimize startup infrastructure cost.

Once usage increases, migrate to:

Ubuntu VPS  
+ Nginx  
+ PHP-FPM  
+ Laravel  
+ MySQL  
+ Redis  
+ Queue Workers  
+ Docker

Then introduce Next.js/NestJS only where business requirements justify them.

---

## 49. Important Development Instruction

Before writing code:

1. Analyze the complete requirements.
2. Identify MVP vs future features.
3. Propose application architecture.
4. Propose folder/module structure.
5. Design the database ER model.
6. List tables and relationships.
7. Identify indexes and constraints.
8. Define roles and permissions.
9. Define complete charter status workflow.
10. Define quotation workflow.
11. Define booking workflow.
12. Define payment workflow.
13. Define cancellation/refund workflow.
14. Define security approach.
15. Define integration architecture.
16. Identify assumptions and potential issues.

Then provide a development plan.

Do NOT immediately generate hundreds of files.

After architecture approval, implement Phase 1 module-by-module.

For every module:

1. Migration
2. Model
3. Relationships
4. Enum/status definitions
5. Form Request validation
6. Service
7. Controller
8. Policies/permissions
9. Routes
10. Blade/UI
11. API where appropriate
12. Tests

Use production-quality Laravel conventions and maintain clean, scalable code throughout the project.
