<?php

declare(strict_types=1);

namespace App\Controllers;

final class PolicyController extends BaseController
{
    public function privacy(): string
    {
        return $this->render('Privacy Policy and Privacy Notice', [
            [
                'heading' => 'Controller and contact',
                'paragraphs' => [
                    'The stated operator for this draft is Sultan Kudarat State University - Information Communication Technology Department. The office address supplied for this draft is EJC Montilla, Tacurong City, Sultan Kudarat, Philippines.',
                    'For privacy requests, contact the Information and Communications Technology office at ictdepartment@sksu.edu.ph. The University must confirm that this is the designated Personal Information Controller and Data Protection Officer contact before treating this draft as final.',
                ],
            ],
            [
                'heading' => 'Information the portal handles',
                'items' => [
                    'Campus ID registration: student number, name, campus, program or strand, year level, section, contact number, SKSU institutional email, optional contact email, and an optional ID photo.',
                    'ICT repair and institutional-email requests: office or unit, client name, contact number, SKSU institutional email, service details, priority, and preferred schedule.',
                    'Password-reset requests: student number, requester name, email or mobile contact, and SKSU institutional email.',
                    'Replacement requests and tracking: student number, campus, request reference, status, and payment/receipt status recorded by authorized staff.',
                    'Client accounts: institutional email and request details needed to associate submissions with an account, display request history, and provide in-app status notifications.',
                    'Staff and client sign-in: institutional account details and, when Google sign-in is used, identity data returned by Google for authentication.',
                ],
            ],
            [
                'heading' => 'Why information is processed',
                'paragraphs' => [
                    'Information is used to receive, verify, route, respond to, and track the service selected; create a limited client account on first submission; associate later requests and status notifications with that account; issue or replace Campus IDs; protect accounts; and keep service and payment records.',
                    'Student identifiers and enrollment details relate to education. The University must assess and protect these records under the Data Privacy Act, including whether any are sensitive personal information and which lawful basis applies to each service.',
                ],
            ],
            [
                'heading' => 'Legal basis and consent',
                'paragraphs' => [
                    'The Data Privacy Act of 2012 (Republic Act No. 10173) allows processing under specific lawful criteria; consent is not automatically the correct basis for every university service. SKSU must identify and document the lawful basis and required safeguards for each form before publishing a final notice.',
                    'The current Campus ID registration form requires a purpose-limited consent checkbox and records a consent timestamp. Other public request forms do not collect a consent checkbox. A required checkbox alone does not establish valid consent or provide a withdrawal process.',
                ],
            ],
            [
                'heading' => 'Who may receive information',
                'paragraphs' => [
                    'Access is intended for the authenticated requester and authorized University staff who process the selected service. The portal may send request details to staff through the configured email service; the production email, hosting, and database providers have not been identified in this project.',
                    'Support Chat is available to public visitors and signed-in users. The current message, recent conversation history, and the portal FAQ knowledge catalog are sent to the Google Gemini API to generate an AI response. Responses are instructed to rely only on that system information. Support Chat does not access account records or perform portal actions. Signed-in users can search records available to their role; this search runs against the application database and does not send its query or records to Gemini. Do not enter passwords or sensitive personal information in Support Chat. Google processes chat submissions under its applicable terms and privacy practices.',
                    'Google is also used as an identity provider for staff and clients who choose Google sign-in. The portal loads SweetAlert2 assets from jsDelivr. The University must confirm the Gemini service terms, lawful basis, retention and cross-border transfer arrangements, and approved vendors before enabling Support Chat in production.',
                ],
            ],
            [
                'heading' => 'Storage and retention',
                'paragraphs' => [
                    'ID photos are stored under the application’s private writable storage, outside the public web directory. Request and student records are stored in the application database.',
                    'No approved retention schedule or automatic per-record deletion period is defined in this project. SKSU must supply its applicable records-retention and backup-disposal schedule before this draft is published as the final notice.',
                ],
            ],
            [
                'heading' => 'Your rights',
                'paragraphs' => [
                    'Subject to the Data Privacy Act and its exceptions, data subjects may exercise rights such as being informed, access, correction, objection, erasure or blocking, data portability, and lodging a complaint with the National Privacy Commission. Contact ictdepartment@sksu.edu.ph to ask how to submit a request.',
                    'The University should provide an accessible process for students, including minors where applicable, to exercise rights and for parents or legal guardians to act when legally authorized.',
                ],
            ],
            [
                'heading' => 'Draft items requiring University review',
                'items' => [
                    'Confirm the University’s formal Personal Information Controller and Data Protection Officer identity and contact.',
                    'Document the lawful basis, specific purposes, recipients/processors, and retention schedule for each service.',
                    'Review and approve Support Chat’s data-sharing, provider terms, and retention settings before enabling it in production.',
                    'Confirm whether minors may use registration forms and what age-appropriate notice or guardian process is required.',
                    'Review the public tracking function and reference-number protections before exposing request status.',
                ],
            ],
        ]);
    }

    public function terms(): string
    {
        return $this->render('Terms and Conditions', [
            [
                'heading' => 'About this portal',
                'paragraphs' => [
                    'The portal provides online entry points for Campus ID registration, ICT service requests, password-reset requests, lost-ID replacement requests, and request tracking. Staff functions are restricted to authorized accounts.',
                ],
            ],
            [
                'heading' => 'Using forms and reference numbers',
                'items' => [
                    'Provide accurate information and submit information about another person only when authorized to do so.',
                    'Do not submit passwords or unrelated sensitive information in a request description.',
                    'Keep request references private. They are used to look up request progress.',
                    'Submitting a request does not itself approve the request, complete a repair, or guarantee a particular processing time or outcome.',
                ],
            ],
            [
                'heading' => 'Payments and university requirements',
                'paragraphs' => [
                    'The portal does not accept online payments. Replacement payments are recorded by authorized University staff; confirm the current fee and official payment instructions with the University before paying.',
                    'Applicable service requirements, official fees, and processing times are governed by current University policies and the relevant Citizen’s Charter, where applicable.',
                ],
            ],
            [
                'heading' => 'Availability and external services',
                'paragraphs' => [
                    'The portal may be changed or temporarily unavailable for maintenance or operational reasons. Google sign-in is provided by Google for eligible staff and client accounts and is subject to Google’s terms and privacy practices.',
                ],
            ],
            [
                'heading' => 'Review required before publication',
                'paragraphs' => [
                    'This draft does not state a dispute venue, liability exclusion, or other contractual term not approved by the University. SKSU’s legal office must review and approve the final terms and any applicable institutional policies.',
                ],
            ],
        ]);
    }

    public function cookies(): string
    {
        return $this->render('Cookie Policy', [
            [
                'heading' => 'Cookies currently used',
                'items' => [
                    'ci_session: the CodeIgniter session cookie used for session state, including authentication and session-based CSRF protection. The configured session lifetime is two hours; the cookie is HttpOnly and uses SameSite=Lax.',
                    'remember: set only when an eligible account selects “Remember me” at sign-in. It keeps an authorized session available for up to 30 days.',
                ],
            ],
            [
                'heading' => 'Cookie consent',
                'paragraphs' => [
                    'The reviewed application does not configure analytics, advertising, or other optional tracking cookies. A cookie-consent banner is therefore not enabled. The remember-me cookie is optional and is set only after a staff member selects the checkbox.',
                    'Session cookies are needed for sign-in, form security, and request processing. Blocking them may prevent these functions from working.',
                ],
            ],
            [
                'heading' => 'Third-party resources',
                'paragraphs' => [
                    'SweetAlert2 styling and scripts are loaded from jsDelivr. Google is contacted when a staff member or client chooses Google sign-in and when a user submits a message to Support Chat. Chat messages, recent conversation history, and the portal FAQ knowledge catalog are sent to Google; signed-in database searches remain within the application. These services may receive ordinary connection data such as an IP address and browser metadata. No optional cookie or analytics use by the production configuration was found in the reviewed application.',
                ],
            ],
            [
                'heading' => 'Changes',
                'paragraphs' => [
                    'If analytics, advertising, embedded media, or other non-essential cookies are introduced, SKSU should update this policy and obtain any legally required choice before enabling them.',
                ],
            ],
        ]);
    }

    public function refunds(): string
    {
        return $this->render('Refund Policy', [
            [
                'heading' => 'Payments are handled by the University',
                'paragraphs' => [
                    'This portal does not collect or process payments online. It records replacement-payment details entered by authorized staff. Do not send money through this website.',
                    'The replacement fee is configurable in the staff settings. The initial seed value in the source code is ₱100, but that is not proof of the current approved fee. Confirm the amount and official payment channel with the University before paying.',
                ],
            ],
            [
                'heading' => 'Refund requests',
                'paragraphs' => [
                    'The portal has no automated refund request or refund-processing feature. Refund eligibility, required documents, approving office, payment method, and timelines must follow the current approved SKSU finance rules.',
                    'For a payment already made, contact the University office responsible for payments and provide the official receipt and request reference. Do not rely on this draft as a promise of refund eligibility or timing.',
                ],
            ],
            [
                'heading' => 'Information required for a final policy',
                'items' => [
                    'The approved fee and any permitted fee exceptions.',
                    'The office and contact channel that accepts refund applications.',
                    'Eligible refund circumstances, documentation, review steps, and decision/repayment timelines.',
                    'The applicable SKSU, government-accounting, and audit rules approved for these payments.',
                ],
            ],
        ]);
    }

    /**
     * @param list<array{heading: string, paragraphs?: list<string>, items?: list<string>}> $sections
     */
    private function render(string $title, array $sections): string
    {
        return view('public/policy', [
            'title' => $title . ' | SKSU-IOMS Service Portal',
            'policyTitle' => $title,
            'sections' => $sections,
        ]);
    }
}
