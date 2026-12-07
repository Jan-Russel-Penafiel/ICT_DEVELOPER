# SKSU-IOMS portal privacy, accessibility, and policy review

**Review date:** 4 December 2026  
**Jurisdiction reviewed:** Philippines (as confirmed for this project)  
**Scope:** Repository-level review of public service forms, request tracking, authentication, cookies, public assets, and shared page layout. This is an engineering review, not legal advice or a formal WCAG conformance assessment.

## What the application does

- Accepts Campus ID registration and stores student numbers, names, campus/program/year/section, contact details, and optional ID photographs.
- Accepts ICT repair, password-reset, and lost-ID replacement requests; authorized staff can record replacement payments.
- Provides public request tracking by reference number. Tracking results include request status and, for ID requests, campus and relevant dates.
- Stores ID photos under `writable/private/`, outside the public directory.
- Uses the `ci_session` session cookie (configured session lifetime: two hours) and the optional `remember` cookie for staff sign-in (up to 30 days when selected). Session cookies are HttpOnly and SameSite=Lax. Production cookies are now marked Secure when `CI_ENVIRONMENT=production`.
- Uses Google OAuth for eligible staff sign-in, loads SweetAlert2 from jsDelivr, and sends application email through a deployment-configured SMTP service. The SMTP, hosting, and database providers are not identified in the repository.
- Has no analytics or advertising integration in the reviewed application code. A consent banner is not appropriate for the currently configured essential session and user-selected remember-me cookies; reassess if non-essential tracking is added.
- Has no customer reviews or testimonials. The public page’s “official portal” and unsupported service-quality language were removed. The remaining service descriptions reflect existing routes and workflows.

## Applicable and potentially applicable Philippine requirements

1. **Data Privacy Act of 2012 (Republic Act No. 10173) and its IRR — directly applicable.**  
   The portal processes identifiable student and staff information, including education-related details and photographs. Provide a clear notice before collection that identifies the controller and privacy contact, purposes and lawful basis, recipients/processors, retention period or criteria, and data-subject rights. Education-related details may qualify as sensitive personal information; the NPC has specifically treated student enrollment/section-type details as sensitive in its advisory opinion. The University privacy office must determine the basis and safeguards for each activity. A checkbox is not automatically the correct lawful basis for all official services.

2. **Children’s privacy guidance — potentially applicable.**  
   If students under 18 can use these forms, the University should assess age-appropriate transparency, lawful authority/guardian involvement where required, and child-focused privacy safeguards. The portal does not currently identify an age or guardian workflow.

3. **Philippine Web Accessibility Policy, DICT Memorandum Circular No. 2017-004, adopting WCAG 2.0 / ISO/IEC 40500 — directly relevant to a government-university website.**  
   It specifically addresses accessible government web content and e-forms. Shared keyboard focus, skip navigation, mobile navigation, image alternatives, field labels, and contrast issues were improved here, but full WCAG testing remains necessary.

4. **National Archives of the Philippines Act (Republic Act No. 9470) — likely relevant to University records.**  
   State universities and colleges are within the public-records framework. The repository has no approved records-retention schedule or automatic per-record disposal policy. SKSU should set retention and authorized-disposal rules with its records officer; do not delete public records solely to satisfy a generic website setting.

5. **Ease of Doing Business and Efficient Government Service Delivery Act (Republic Act No. 11032) — likely relevant to public service transparency.**  
   Confirm the applicable Citizen’s Charter requirements for each service, including published requirements, fees, and processing times. The application currently does not publish an approved service timetable or refund timetable.

6. **Intellectual Property Code (Republic Act No. 8293) — relevant to logos and other visual assets.**  
   The only raster assets found in `public/` are `ccslogo.png` and `sksu.png`. The repository does not record their source, owner, or permission. The root MIT `LICENSE` covers the CodeIgniter starter/framework terms, not these institutional marks. Confirm written authorization and retain the approved source/usage terms.

7. **Consumer and online-transaction statutes — scope requires legal confirmation.**  
   Republic Act No. 11967 (Internet Transactions Act) and Republic Act No. 7394 (Consumer Act) are not clearly triggered by the reviewed workflow because the portal does not sell goods or take online payment; replacement payments are recorded by a cashier. If the University sells/collects online or offers paid services through this portal, re-evaluate disclosures, cancellation/refund, and consumer-redress duties before enabling that flow. Republic Act No. 8792 (Electronic Commerce Act) is relevant to electronic records and transactions but does not, by itself, establish a general cookie-banner requirement.

## Unresolved items — obtain University approval before treating policy pages as final

- Confirm the formal Personal Information Controller and Data Protection Officer designation. The project owner supplied `ictdepartment@sksu.edu.ph` as the privacy contact; confirm that it is monitored and approved for data-subject requests.
- Establish and publish the lawful basis, precise purpose, recipients/processors, retention schedule, backup deletion rules, and rights/request process for each form. The policy pages are intentionally marked **Draft for University review** until those details are approved.
- Confirm whether minors use ID registration and provide an age-appropriate notice/guardian process if required.
- Assess the public tracker: anyone with a reference can query request progress, and legacy references were generated with only 24 bits of random suffix. New references now use 64 random bits, but existing references remain unchanged and there is no verified rate limit or additional identity check. Decide whether to add stronger access verification and rate limiting before production use.
- Identify production hosting, database, SMTP, Google OAuth, and CDN arrangements, including any cross-border processing or transfers, and document processor safeguards.
- Confirm the live replacement fee, approved payment channels, refund eligibility, required records, approving office, contact details, and timelines. The seed contains ₱100 as a configurable default, not a confirmed current fee. This application does not accept or issue refunds.
- Obtain written permission/provenance for both logos and retain it with release records.
- Publish current Citizen’s Charter requirements, fees, and service targets as approved by SKSU.
- Run a full keyboard-only, screen-reader, mobile, and contrast review of public and authenticated staff workflows. This code change is not a conformance certificate.

## Official sources

- [Republic Act No. 10173 — National Privacy Commission](https://privacy.gov.ph/data-privacy-act/)
- [Implementing Rules and Regulations of RA 10173 — National Privacy Commission](https://privacy.gov.ph/implementing-rules-regulations-data-privacy-act-2012/)
- [NPC Advisory Opinion No. 2020-046 — education-related student information](https://privacy.gov.ph/wp-content/uploads/2020/12/Redacted-Advisory-Opinion-No.-2020-046.pdf)
- [NPC child-oriented transparency guidance and FAQs](https://privacy.gov.ph/wp-content/uploads/2024/12/FAQs-Advisory-on-Guidelines-on-Child-Oriented-Transparency.pdf)
- [Philippine Web Accessibility Policy, DICT MC 2017-004 — NCDA](https://ncda.gov.ph/memorandum-circular-no-2017-004-prescribing-the-philippine-web-accessibility-policy-and-adopting-for-this-purpose-iso-iec-405002012-information-technology-w3c-web-content-accessibility-gu/)
- [Republic Act No. 9470 — Lawphil](https://lawphil.net/statutes/repacts/ra2007/ra_9470_2007.html)
- [Republic Act No. 11032 — Lawphil](https://lawphil.net/statutes/repacts/ra2018/ra_11032_2018.html)
- [Republic Act No. 8293 — Lawphil](https://lawphil.net/statutes/repacts/ra1997/ra_8293_1997.html)
- [Republic Act No. 11967 — Lawphil](https://lawphil.net/statutes/repacts/ra2023/ra_11967_2023.html)
- [Republic Act No. 7394 — Senate Legislative Reference Bureau](https://issuances-library.senate.gov.ph/legislative%2Bissuances/Republic%20Act%20No.%207394)
- [Government Accounting Manual — Commission on Audit](https://www.coa.gov.ph/abc-help/rules-on-government-accounting/)
