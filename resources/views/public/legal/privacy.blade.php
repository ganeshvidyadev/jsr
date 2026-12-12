@extends('public.legal.layout')

@section('title', 'Privacy Policy')
@section('meta_description', 'Privacy Policy for JSR Aviation Private Limited (jsraviation.co.in), detailing data collection, DGCA/BCAS passenger KYC handling, security, cookies, and data principal rights.')
@section('canonical', route('privacy'))
@section('badge', 'Privacy & Data Protection')
@section('heading', 'Privacy Policy')
@section('subheading', 'JSR Aviation Private Limited (jsraviation.co.in) · Effective Date: ' . now()->format('d F Y'))

@section('content')
    <h2>1. Information We Collect</h2>
    <p>To process charter quotations, coordinate flight operations, and comply with aviation regulations, we collect the following categories of information:</p>
    <ul>
        <li><strong>Contact and Account Information:</strong> Full name, email address, phone number, billing address, company/organization name, and GST details (for corporate invoicing).</li>
        <li><strong>Booking and Itinerary Details:</strong> Departure and arrival locations, preferred travel dates and timings, passenger count, purpose of charter (e.g., corporate travel, weddings, events, pilgrimage, medical/VIP movement), and baggage specifications.</li>
        <li><strong>Passenger Manifest and KYC Data:</strong> Full legal names, ages/dates of birth, gender, nationality, and copies of government-issued photo identification (such as Aadhaar, Passport, PAN Card, or Voter ID) as mandated by the Directorate General of Civil Aviation (DGCA), Bureau of Civil Aviation Security (BCAS), and airport authorities.</li>
        <li><strong>Payment and Transaction Information:</strong> Billing records, transaction reference numbers, and payment confirmations. We do not store complete credit/debit card numbers or net-banking credentials on our servers; payments are processed through secure, PCI-DSS compliant payment gateways or direct bank transfers.</li>
        <li><strong>Technical and Usage Data:</strong> IP address, browser type, device information, operating system, pages visited, and cookies collected automatically when you interact with <a href="https://jsraviation.co.in">jsraviation.co.in</a>.</li>
    </ul>

    <h2>2. How We Use Your Information</h2>
    <p>We use the collected information strictly for legitimate business and regulatory purposes, including:</p>
    <ul>
        <li><strong>Quotation and Charter Fulfillment:</strong> Evaluating route feasibility, checking aircraft availability, and generating accurate charter quotes.</li>
        <li><strong>Third-Party Operator Coordination:</strong> Sharing necessary flight parameters (route, travel dates, passenger count, and timings) with DGCA-certified Non-Scheduled Operator Permit (NSOP) holders and charter partners to source aircraft and execute flights.</li>
        <li><strong>Aviation Security and Regulatory Compliance:</strong> Submitting mandatory passenger manifests and identity details to charter operators, airport ground handlers, Air Traffic Control (ATC), DGCA, and security agencies for flight clearances, landing permits, and watch-hour extensions.</li>
        <li><strong>Customer Support and Communication:</strong> Sending booking confirmations, flight crew/aircraft details, itinerary updates, invoices, and responding to inquiries.</li>
        <li><strong>Platform Improvement and Legal Compliance:</strong> Enhancing website functionality, preventing fraud, enforcing our <a href="{{ route('terms') }}">Terms &amp; Conditions</a> (including payment, halt, and cancellation policies), and fulfilling tax or statutory obligations.</li>
    </ul>

    <h2>3. Sharing and Disclosure of Information</h2>
    <p>JSR Aviation Private Limited acts as a charter booking platform and aggregator connecting customers with licensed aircraft operators. We do not sell, rent, or trade your personal data to third parties for marketing purposes. We share your information only with:</p>
    <ul>
        <li><strong>Charter Operators and Aviation Partners:</strong> Licensed third-party aircraft and helicopter operators (such as our empanelled NSOP charter partners) strictly to obtain net-rate quotations, verify aircraft airworthiness/availability, and execute your booked charter.</li>
        <li><strong>Airport and Ground Handling Agencies:</strong> Fixed-Base Operators (FBOs), airport authorities, and ground handling agents to arrange VIP lounge access, ramp transfers, baggage handling, and security clearances.</li>
        <li><strong>Government and Regulatory Authorities:</strong> DGCA, BCAS, customs/immigration authorities (where applicable), law enforcement, or tax authorities when required by law or aviation safety mandates.</li>
        <li><strong>Service Providers:</strong> Trusted third-party vendors providing cloud hosting, payment processing, CRM, and communication services under strict confidentiality obligations.</li>
    </ul>

    <h2>4. Data Security and Retention</h2>
    <ul>
        <li><strong>Security Measures:</strong> We implement reasonable security practices, including SSL/TLS encryption, access controls, and secure servers, to protect your personal data against unauthorized access, alteration, disclosure, or destruction.</li>
        <li><strong>Data Retention:</strong> We retain your personal data and flight records only for as long as necessary to fulfill the purposes outlined in this policy, comply with statutory aviation record-keeping mandates, resolve disputes, and satisfy tax and corporate accounting laws in India.</li>
    </ul>

    <h2>5. Cookies and Tracking Technologies</h2>
    <p>Our website (<a href="https://jsraviation.co.in">jsraviation.co.in</a>) uses cookies and similar technologies to remember your preferences, analyze website traffic, and improve user experience. You can control or disable cookies through your browser settings, though certain features of the website may not function optimally if cookies are disabled.</p>

    <h2>6. Your Rights as a Data Principal</h2>
    <p>Under applicable Indian data protection laws, you have the right to:</p>
    <ul>
        <li>Request access to a summary of the personal data we hold about you.</li>
        <li>Request correction, updating, or completion of inaccurate personal data.</li>
        <li>Withdraw consent for non-essential processing (note that withdrawing consent for mandatory passenger/KYC data may prevent us from executing an active flight booking due to aviation security rules).</li>
        <li>Request erasure of personal data that is no longer required for the purpose collected or under legal retention mandates.</li>
    </ul>

    <h2>7. Third-Party Links</h2>
    <p>Our website may contain links to third-party websites or payment portals. We are not responsible for the privacy practices or content of external sites, and we encourage you to review their respective privacy policies.</p>

    <h2>8. Changes to This Privacy Policy</h2>
    <p>We reserve the right to update or modify this Privacy Policy at any time to reflect changes in our operations, partner ecosystem, or legal requirements. Updated versions will be posted on <a href="https://jsraviation.co.in">jsraviation.co.in</a> with a revised effective date.</p>

    <h2>9. Contact Us &amp; Grievance Officer</h2>
    <p>For any questions, data access/correction requests, or privacy-related grievances, please contact our Grievance Officer:</p>
    <div class="contact-box">
        <strong>Grievance Officer — JSR Aviation Private Limited</strong><br>
        Email: <a href="mailto:info@jsraviation.co.in">info@jsraviation.co.in</a><br>
        Phone / WhatsApp: <a href="https://wa.me/918595941674" target="_blank" rel="noopener noreferrer">+91 8595941674</a><br>
        Address: Unit No. 309, 3rd Floor, Tower-A of Eleven Bay (former SAS Tower), Support Area, Medicity, Sector-38, Gurgaon 122001, Haryana, India
    </div>
@endsection
