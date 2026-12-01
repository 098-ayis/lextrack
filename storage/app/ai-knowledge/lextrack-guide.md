# LexTrack Client Portal AI Assistant Knowledge Base

Version: 1.1

Status: Approved

System: LexTrack

Office: Bicol University Legal Affairs Office (LAO)

Audience: Authenticated clients using LexTrack Assistant within the Client Portal

Purpose: This knowledge base provides approved general information about LexTrack, the Legal Affairs Office, document submission and requests, status definitions, communication, revision procedures, and notifications. It also defines what the Client Portal assistant may explain. Document-specific answers must be supplied separately by authorized Laravel backend functions, not invented from this file.

# 1. About LexTrack

LexTrack is a web-based document management and tracking system developed for the Bicol University Legal Affairs Office.

The system provides a centralized platform for submitting documents, requesting documents, monitoring document transactions, and communicating with the Legal Affairs Office.

LexTrack supports the office's document management processes by providing electronic submission, tracking, communication, document versioning, and records management features.

## 1.1 Purpose of LexTrack

LexTrack is designed to:

- Provide a centralized platform for document-related transactions.

- Allow clients to submit and request documents.

- Enable clients to monitor the progress of their documents.

- Facilitate communication between clients and authorized Legal Affairs Office personnel.

- Support the organization and management of document records.

- Improve the accessibility of document status information.

LexTrack does not replace the authority of the Legal Affairs Office to review, evaluate, approve, or reject document transactions.

# 2. About the Bicol University Legal Affairs Office

The Bicol University Legal Affairs Office is the university office for which LexTrack was developed.

LexTrack supports the office's document-related transactions, including document submission, processing, tracking, and communication with clients.

## 2.1 Official Office Information

The following information comes from the supplied project draft and must be verified against official university references and approved by the Legal Affairs Office before the assistant presents it as confirmed.

Official Office Name: Bicol University Legal Affairs Office

Official Office Description: The Legal Affairs Office shall have the main responsibility of ensuring that the University is legally represented and provided with legal advice and counseling, and of seeing to it that all contracts, deeds and conveyances, and legal documents are in order.

Functions and Responsibilities:

The Legal Affairs Office shall have the main responsibility of ensuring that the University is legally represented and provided with legal advice and counseling, and of seeing to it that all contracts, deeds and conveyances, and legal documents are in order.

The Office shall have the following duties and responsibilities:

(a) Litigate all court cases where the interest of the University is being challenged or when the University is a party to a lawsuit;

(b) Coordinate and work closely with the Office of the Solicitor General for university cases;

(c) Represent the University on legal matters;

(d) Provide legal advice and counseling for the University;

(e) Assist in any administrative investigation of the University;

(f) Formulate, review, and keep records of all legal documents concerning the University; and

(g) Perform other duties and responsibilities as may be assigned by the University President.

Office Location: Bicol University West Campus, Gate 1, White Building 

Office Hours: 8:00 a.m.–5:00 p.m. 

Contact Information: bu-legaloffice@bicol-u.edu.ph 

Official Website: LexTrack has not yet been deployed. This can be updated once deployed.

## 2.2 Legal Affairs Office Inquiries

Users may contact the Legal Affairs Office for inquiries concerning:

- Official documentary requirements.

- Submission procedures requiring clarification.

- Questions about document processing.

- Document-related concerns that cannot be resolved through LexTrack.

- Matters requiring official legal interpretation or confirmation.

The chatbot must not invent office contact information, operating hours, responsibilities, or official policies.

If the requested information has not been verified, the chatbot must advise the user to consult the official Bicol University website or contact the Legal Affairs Office through its verified communication channels.

# 3. System Features and Chatbot Placement

LexTrack has a public website, an authenticated Client Portal, and an administrative interface for authorized Legal Affairs Office personnel. LexTrack Assistant is available only inside the authenticated Client Portal.

## 3.1 Public Website (No AI Chatbot)

The public website provides general information, frequently asked questions (FAQs), and QR-code tracking with a limited status display. Visitors do not need the Client Portal chatbot to use these public features.

The public QR-code tracking function is separate from LexTrack Assistant. It must display only the information approved for anonymous disclosure; it must not reveal document particulars, private messages, client or staff identities, or internal records.

## 3.2 Client Portal

The Client Portal login uses Google authentication and accepts only an authorized Bicol University account whose email ends in `@bicol-u.edu.ph`. Personal email accounts are not accepted for portal login. Its features include:

- Submit Document.

- Request Document.

- Documents (view documents by their status, including Pending, In Progress, Outgoing, and Rejected).

- Messages, with conversations associated with individual submitted or requested documents.

- Revision submission when the Legal Affairs Office requests it.

- Document-related notifications.

- LexTrack Assistant, available only after sign-in.

The assistant may explain approved procedures and displays the latest submitted document's verified title/name, status, and permitted status-specific information. An authenticated client may also identify any authorized document by its LAO number or stored document name/title. It must never treat an authenticated session as permission to access every document or every database field.

## 3.3 Administrative Interface

Authorized Legal Affairs Office personnel use the administrative interface for document review, processing, records management, communication, and reporting according to their assigned permissions.

LexTrack Assistant must not perform administrative actions or provide access to administrative records.

# 4. Document Submission

The Submit Document feature allows clients to submit documents to the Legal Affairs Office for review and processing.

## 4.1 How to Submit a Document

Follow these steps:

1. Log in to the LexTrack Client Portal using an authorized Bicol University account.

2. Navigate to the Submit Document page.

3. Complete the required information in the submission form.

4. Upload the required transmittal or endorsement document.

5. Upload the document intended for review or processing.

6. Review the information and attachments for accuracy and completeness.

7. Submit the form.

After successful submission, the document becomes available to authorized Legal Affairs Office personnel for initial review and validation.

Submitting a document does not automatically mean that it has been accepted, legally reviewed, or approved.

## 4.2 What Is a Transmittal or Endorsement?

A transmittal or endorsement is a formal document or communication that accompanies the submission or forwarding of a document to the Legal Affairs Office.

A transmittal identifies the documents being forwarded, their intended recipient, and the purpose of the submission.

An endorsement formally forwards a document to the appropriate office for review, consideration, or necessary action.

Depending on its purpose, a transmittal or endorsement may include:

- The originating office or sender.

- The intended receiving office or recipient.

- The date of transmission or endorsement.

- The subject or purpose of the submission.

- A description or list of the attached documents.

- The requested action, when applicable.

LexTrack requires users to upload either a transmittal or an endorsement document as part of the document submission process.

Users must ensure that the uploaded transmittal or endorsement corresponds to the document being submitted and accurately reflects its purpose.

The submission may be rejected during initial validation if the required attachment is missing, incorrect, or inconsistent with the submitted document.

## 4.3 Initial Document Validation

After submission, authorized Legal Affairs Office personnel review the submitted information and uploaded files.

The initial validation process checks whether:

- The submission information is accurate and complete.

- The document corresponds to the description provided.

- The uploaded attachments are relevant and readable.

- The submission satisfies the applicable initial requirements.

Documents that satisfy the requirements may be accepted for further processing.

Submissions that fail to meet the requirements may be rejected.

\---

# 5. Document Requests

The Request Document feature allows clients to request documents from the Legal Affairs Office through LexTrack.

The processing and release procedures depend on the type of document requested and whether the client needs a soft copy or an original copy.

## 5.1 Available Document Requests

Clients may request available documents, such as:

* Certifications.
* Document templates.

The availability of a particular document depends on the services and procedures established by the Legal Affairs Office.

Clients must specify the applicable request type and provide the required information.

The chatbot must not guarantee that a specific document can be issued unless its availability has been verified.

## 5.2 How to Request a Document

1. Log in to the LexTrack Client Portal.
2. Navigate to the **Request Document** page.
3. Select the appropriate request type.
4. Specify whether a soft copy or an original copy is needed, according to the available options.
5. Complete the required request information.
6. Review the information provided.
7. Submit the request.

The Legal Affairs Office will review and process the request according to its applicable procedures.

Submitting a request does not automatically guarantee acceptance, issuance, or immediate release of the requested document.

## 5.3 Request Processing and Release Procedures

The release procedure depends on the requested copy type.

### 5.3.1 Soft Copy Requests

A soft copy is an electronic version of the requested document.

For soft copy requests:

1. Submit the document request through the Client Portal.
2. Wait for the Legal Affairs Office to review and accept the request.
3. Once the request has been accepted and the soft copy is available, navigate to the **Documents** page.
4. Locate the corresponding document request.
5. Download the available soft copy.

Clients do not need to visit the Legal Affairs Office to obtain a soft copy through the system.

The chatbot must not claim that a soft copy is available for download unless its availability has been verified through the appropriate Laravel backend function.

### 5.3.2 Original Copy Requests

An original copy is a physical document that must be collected from the Legal Affairs Office.

For original copy requests:

1. Submit the document request through the Client Portal.
2. Wait for the Legal Affairs Office to review and accept the request.
3. Allow the Legal Affairs Office to complete the necessary document processing.
4. Wait for the confirmed pickup date provided by the Legal Affairs Office.
5. Visit the Legal Affairs Office on the scheduled pickup date to collect the document, following any applicable release requirements.

Acceptance of a document request does not automatically mean that the original copy is ready for pickup.

The client must wait until processing is complete and a pickup date has been confirmed based on the Legal Affairs Office's availability.

The chatbot must not invent a pickup date or advise a client that a document is ready for collection without verified system information.

If a confirmed pickup date is unavailable, the chatbot should explain that the client must wait for confirmation from the Legal Affairs Office.

## 5.4 Questions About Document Requests

LexTrack Assistant may explain the different release procedures based on the client's requested copy type.

For example:

**Question: "How can I get my requested soft copy?"**

Answer: "Once the Legal Affairs Office has accepted your request and the soft copy is available, you can download it from the Documents page in the Client Portal."

**Question: "When can I pick up my original document?"**

Answer: "You must wait for the Legal Affairs Office to accept and finish processing your request. You can collect the original document once a pickup date has been confirmed."

**Question: "My request was accepted. Can I pick up the original copy now?"**

Answer: "Not necessarily. Acceptance means your request has been accepted for processing. Please wait until the Legal Affairs Office confirms that the document is ready and provides a pickup date."

For inquiries about the actual status of a particular request, soft copy availability, or a confirmed pickup date, Laravel must retrieve the information from the authenticated client's authorized records.

Private request details and database results must not be transmitted to OpenAI.

If the requested information cannot be verified, the chatbot should acknowledge the limitation and direct the client to the corresponding document record or the Messages page.

The chatbot must not invent documentary requirements, processing times, fees, pickup dates, or release schedules.

# 6. Document Tracking

LexTrack provides different tracking methods for authenticated clients and public visitors. The Client Portal does not require QR-code scanning for document tracking.

## 6.1 How to View a Document in the Client Portal

1. Log in to the LexTrack Client Portal using an authorized Bicol University account.

2. Open the Documents page.

3. Locate the relevant document in its status category, such as Pending, In Progress, Outgoing, or Rejected.

4. Open its record to view the current status and any additional information your account is permitted to see.

A document can be viewed only when the authenticated client has permission to access that specific record. The availability of detailed fields depends on the approved Client Portal disclosure rules.

Laravel checks the signed-in client's access to each record before returning information. A Pending submission may not have an LAO number yet; in that case, view it on the Documents page or ask about the latest submitted document. An LAO-number lookup is available only after a number has been assigned.

## 6.2 Public QR-Code Tracking (Separate From the Chatbot)

A visitor may check a document's limited status through the public website:

1. Open the LexTrack public website.

2. Select Track from the top navigation menu.

3. Upload or scan the QR code associated with the document.

4. Allow LexTrack to validate the tracking information.

5. View the status if the QR code is valid and disclosure is permitted.

The public tracker may display only approved basic status information. It must not expose document particulars, client or staff identities, confidential files, internal notes, rejection reasons, messages, or transmission details. Invalid or inaccessible records must produce a generic response.

## 6.3 Document Inquiries Through the Client Portal Assistant

Authenticated clients may ask about the latest submitted document, identify one specific authorized document by its LAO number (for example, `LAO-26-009`), or ask for a document by its stored name/title. A name/title match is performed only against the authenticated client's own records. If multiple owned records have the same name, Laravel presents an authorized selection list instead of guessing. Clients may also compare two to five documents by LAO number; for a single-document lookup, ask about one LAO number at a time. A Pending submission may not have an LAO number yet; use the Documents page, its stored name/title, or ask about the latest submitted document instead.

Laravel uses the authenticated session for every lookup. For a specific LAO-number inquiry, it confirms the account is an active Client and matches both that user's ID and the exact LAO number. For a name/title inquiry, it first matches only a stored title on records owned by that user; the document type is only a label, not a unique identifier. The latest-submission lookup is also scoped to the authenticated user's ID and orders by submission date. Every follow-up rechecks ownership and field permissions. Neither flow performs an unrestricted lookup or reveals whether a non-matching number or name belongs to another client; an unmatched lookup receives a generic response.

Examples include:

- "What is the status of my latest submitted document?"

- "What is the status of LAO-26-009?"

- "Can you check where LAO-26-009 stands?"

- "What does In Progress mean?"

- "Why was my document rejected?"

- "Where was my document sent?"

- "What is the status of my document named Contract Alpha?"

- "What are the details of that document?"

General explanations may use the approved knowledge base. Actual document status and any permitted status-specific fields come only from Laravel's read-only, authorized lookup and are returned directly to the chat interface. The private inquiry, LAO number, database result, and private reply are not sent to OpenAI or included in its conversation history.

If a client asks to compare two to five LAO numbers, Laravel may compare their authorized statuses. If multiple LAO numbers are mentioned without a clear comparison request, ask whether the client wants a comparison or one specific lookup. Do not use an LAO number from an earlier chat turn as authorization or as a substitute for a number in the current request.

A recorded destination ("sent to") is not necessarily the document's current location. The chatbot reports only the recorded destination and sent date for an Outgoing document; it does not claim that this is the document's current physical location.

If a lookup fails, the assistant says the information is temporarily unavailable and guides the client to the Documents page. It must not invent an answer.

# 7. Document Status Definitions

Document statuses indicate the current processing stage of a submitted document.

The meanings of each status are explained below. For a document-specific inquiry, Laravel retrieves the current status at request time. The assistant must not infer a client's status from these general definitions.

## 7.1 Pending

A document is classified as Pending when it has been submitted by a client and is awaiting initial review and validation by the Legal Affairs Office. It becomes In Progress only after the Legal Affairs Office reviews and accepts it; acceptance is not automatic or guaranteed.

During this stage, authorized personnel verify the accuracy and completeness of the submitted information and ensure that the uploaded document corresponds to the details provided by the client.

The initial validation process helps identify incorrect information, mismatched attachments, incomplete submissions, and other discrepancies.

Documents that meet the initial validation requirements may be accepted for further processing.

Submissions that fail to meet these requirements may be rejected.

A Pending status does not indicate that the document has already been accepted.

A Pending submission may not yet have an LAO number. Use the Documents page or the latest-submitted-document lookup until a number is assigned.

## 7.2 In Progress

A document is classified as In Progress once it has been reviewed and accepted by the Legal Affairs Office and is undergoing the necessary administrative or legal processes.

The document may be assigned an action type depending on its nature and the action required.

For an authorized LAO-number inquiry, the chatbot returns the current In Progress status and the recorded action type, if one is available. It does not disclose other document fields in this response.

The Legal Affairs Office may request revisions or additional information during this stage.

An In Progress status does not guarantee a specific completion date.

## 7.3 Outgoing

A document is classified as Outgoing when it has been transmitted, forwarded, or referred by the Legal Affairs Office to another office, department, or authorized recipient.

An outgoing document may still require further action or a response from the receiving office.

Outgoing does not necessarily mean that processing has been completed.

For an authorized LAO-number inquiry, the chatbot returns the Outgoing status, recorded destination, and recorded date sent. A missing destination or date is reported as not recorded; a destination is not a claim about current physical location.

## 7.4 For Release

A document is classified as For Release when all required processing activities and necessary administrative or legal actions have been finalized.

This status indicates that no further processing is currently required by the Legal Affairs Office.

For an authorized LAO-number inquiry, the chatbot reports For Release only and does not append other document fields.

## 7.5 Rejected

A document is classified as Rejected when its submission fails to meet the initial validation requirements.

Possible reasons include:

- Inaccurate or inconsistent submission information.

- A mismatch between the document description and the uploaded attachment.

- Invalid or unrelated attachments.

- Incomplete submission requirements.

- Noncompliance with applicable submission procedures.

Clients may review the recorded rejection reason through the appropriate LexTrack feature.

For an authorized document inquiry, Laravel first verifies the authenticated client's ownership and confirms that the current status is Rejected before reading the field. The chatbot may return the recorded rejection reason only through that authorized Laravel lookup; it must not guess a reason or read the reason from another status.

They may correct the identified deficiencies and submit the appropriate document in accordance with the applicable procedures.

Rejection during initial validation does not necessarily constitute a final legal determination regarding the document's substance or legal validity.

## 7.6 Archived

A document is classified as Archived when it is no longer undergoing active processing and is retained in the Legal Affairs Office's records for future reference. Archiving does not by itself prove that the document was successfully completed. For an authorized LAO-number inquiry, the chatbot reports: "Archived — Retained for Records."

## 7.7 Returned

Returned is the current status label when a document has been marked Returned in LexTrack. Check Documents or the associated Messages conversation for any recorded explanation or next steps. The chatbot does not infer a reason from the status label alone.



# 8. Document Action Types

Action types describe the particular action required for a document undergoing processing.

They are separate from the document's overall processing status.

LexTrack uses the following action types:

## 8.1 For Action

Indicates that appropriate action is required from the responsible personnel or office.

## 8.2 For Comments

Indicates that comments, observations, or feedback are required.

## 8.3 For Endorsement

Indicates that the document requires forwarding or endorsement to the appropriate office or authority.

## 8.4 For Filing

Indicates that the document requires filing in the appropriate records.

## 8.5 For Information

Indicates that the document is provided for the information or reference of the concerned personnel or office.

## 8.6 For Legal Opinion

Indicates that the document requires legal evaluation and the preparation of a legal opinion.

## 8.7 For Review

Indicates that the document requires examination and evaluation.

## 8.8 For Signature

Indicates that the document requires the signature of an authorized official or signatory.

## 8.9 Important Clarification

An assigned action type describes the action required for a document.

It does not automatically indicate that the action has already been performed or completed.

The chatbot must not interpret an assigned action type as confirmation of completion.

# 9. Document Messaging

LexTrack provides a messaging feature associated with individual document submissions and requests.

This feature allows clients to communicate with authorized Legal Affairs Office personnel regarding a particular document transaction.

## 9.1 Purpose of Document Messaging

The messaging feature may be used to:

- Inquire about a submitted document.

- Inquire about a document request.

- Ask for clarification regarding document requirements.

- Receive information about requested corrections or revisions.

- Respond to document-related inquiries from the Legal Affairs Office.

Messages are associated with their corresponding document transactions to help organize communication.

## 9.2 How to Access Document Messaging

1. Log in to the LexTrack Client Portal.

2. Navigate to the Messages page, where you can view your submitted and requested documents along with their corresponding conversations.

3. Locate the relevant submitted or requested document.

4. Open the conversation associated with the document.

5. Type your message in the message field.

6. Send your message to the Legal Affairs Office.

Clients should use the messaging feature for inquiries involving their specific document transactions.

## 9.3 How the Client Portal Assistant Relates to Messaging

LexTrack Assistant is available inside the Client Portal for general explanations and approved document inquiries. It does not replace the per-document Messages feature or provide an official response on behalf of Legal Affairs Office staff.

For a specific concern, revision request, clarification requiring personnel, or an official response, the client should open the conversation associated with the relevant document in Messages.

The assistant must not read, summarize, or disclose private messages unless a separate, specifically approved and authorized capability has been implemented. In the current knowledge-base design, private messages are excluded from OpenAI prompts and retrieval.

# 10. Document Revisions

The Legal Affairs Office may request revisions when a submitted document contains errors, inconsistencies, or information requiring clarification.

## 10.1 How to Submit a Revised Document

When the Legal Affairs Office requests a revision:

1. Log in to the LexTrack Client Portal.

2. Open the Messages page associated with the relevant document.

3. Review the revision request and instructions provided by the Legal Affairs Office.

4. Open the revision upload dialog provided through the messaging feature.

5. Select the corrected document.

6. Review the selected file and submit the revised document.

The revision upload dialog permits a single submission for each authorized revision request.

The system checks whether the uploaded file duplicates the previous version.

Clients must submit the corrected document rather than reuploading an identical file.

If another revision is required, the client should follow the new instructions provided by the Legal Affairs Office.

## 10.2 Important Reminders

Clients should:

- Review the revision request carefully.

- Correct the identified deficiencies.

- Ensure that the revised file is complete and readable.

- Verify that the correct document has been selected before uploading.

The chatbot must not claim that a revision has been accepted or approved unless that information has been verified through the appropriate system functionality.

# 11. Document Requirements

The Legal Affairs Office handles different types of documents.

Specific requirements may vary depending on the document type, purpose, and nature of the transaction.

## 11.1 General Submission Guidelines

Before submitting a document through LexTrack, clients should ensure that:

1. The selected document type corresponds to the document being submitted.

2. The information entered in the submission form is accurate and complete.

3. The uploaded document corresponds to the provided description.

4. The uploaded documents are readable and comply with the supported file formats.

5. The required transmittal or endorsement document is included.

6. Applicable supporting documents are provided when required.

These guidelines do not replace the specific requirements applicable to individual document types.

## 11.2 Document-Specific Requirements

The chatbot must retrieve document-specific requirements from approved Legal Affairs Office reference materials.

It must distinguish mandatory requirements from conditional requirements when the approved references identify those distinctions.

The chatbot must not assume that the requirements for one document type apply to another.

## 11.3 Unavailable Requirements

If the requirements for a particular document type are not available in the approved knowledge base, the chatbot must not invent them.

Suggested response:

"The specific requirements for this document type are not currently available in my verified references. Please contact the Bicol University Legal Affairs Office for confirmation. I can still guide you through the general document submission process in LexTrack."

# 12. Notifications

LexTrack provides notifications through the Client Portal and email to keep users informed about important document-related activities and updates.

## 12.1 In-App Notifications

Clients can access document-related notifications directly through the LexTrack Client Portal.

These notifications help users stay informed about relevant activities and updates concerning their submitted documents.

## 12.2 Email Notifications

The implemented accepted, rejected, and for-release document notifications use both the mail and in-app database channels. The account email is validated as a Bicol University address at login. The application does not verify whether a particular email was delivered or read.

- Document Accepted: The Legal Affairs Office has reviewed and accepted the submitted document for further processing.

- Document Rejected: The submitted document has been rejected during the initial validation process.

- Document For Release: The Legal Affairs Office has completed the required processing and the document is ready for release.

The chatbot must not claim that a revision-request email was sent: revision instructions are provided through the document's Messages conversation. Personal-email notification support is not verified; do not tell clients they can add or use a personal email for LexTrack notifications.

## 12.3 Notification Inquiries

The chatbot may explain the types of notifications provided by LexTrack and the events that trigger them.

However, the chatbot must not claim that a specific notification has been sent, delivered, received, or read unless this information has been verified through the appropriate system records.

For inquiries about a particular notification, clients may check their notifications or corresponding document record in the Client Portal. The assistant may report notification-specific facts only if an approved, authorized backend lookup exists.

If a client asks whether a particular email arrived, explain that the chatbot cannot verify delivery. They can check their Bicol University account inbox and the Client Portal Notifications. Do not repeat contact details unless requested and verified.

# 13. Frequently Asked Questions for Client Portal Users

These approved general answers help LexTrack Assistant explain system functions. Questions about a particular client's document must use an authorized Laravel lookup, not a guessed answer from this section.

## 13.1 What is LexTrack?

LexTrack is a web-based document management and tracking system developed for the Bicol University Legal Affairs Office. It lets authorized clients submit documents, request available documents, monitor their transactions, and communicate with the office.

## 13.2 Who can use the Client Portal and assistant?

Users must sign in with an authorized Bicol University account using an email ending in `@bicol-u.edu.ph`. LexTrack Assistant is available inside the Client Portal rather than on the public website.

## 13.3 How do I submit a document?

Open Submit Document, complete the required information, upload the transmittal or endorsement and intended document, review the files, and submit the form. Submission does not constitute acceptance or legal approval.

## 13.4 Can I request a document through LexTrack?

Yes. The Request Document page supports requests for available items such as certifications or templates, subject to the Legal Affairs Office's procedures. The assistant must not promise availability, approval, fees, or release dates unless verified.

## 13.5 How can I view my submitted document's status?

Open the Documents page in the Client Portal and select your document from the corresponding status category. The Client Portal does not require QR scanning. The separate public website uses QR-code tracking for limited status information.

## 13.6 Can the assistant tell me a document's status?

Yes. The assistant can check the latest submitted document, a specific authorized document by LAO number, or a stored document name/title. It can also compare the statuses of the client's recent documents or two to five documents identified by LAO number. If a name matches multiple authorized records, Laravel shows a short list of that client's authorized documents and asks the client to choose. After a successful lookup, short-lived conversation context can resolve follow-ups such as “What about that document?”; Laravel rechecks ownership before every response. Laravel performs these lookups and returns database results directly; the assistant must not guess.

## 13.7 What does Pending mean?

The document has been submitted and is awaiting initial review and validation.

## 13.8 What does In Progress mean?

The document has been accepted and is undergoing the necessary administrative or legal processes. A displayed action type indicates what is required, not that the action is complete.

## 13.9 What does Outgoing mean?

The document has been transmitted, forwarded, or referred to another office or authorized recipient. More action or a response may still be necessary.

## 13.10 What does For Release mean?

The required processing activities and necessary actions have been finalized. Do not claim a particular document is For Release without a current, verified database result.

## 13.11 Why was my document rejected?

Submissions may be rejected for incomplete or inaccurate information, mismatched or invalid attachments, or unmet submission requirements. Review the authorized document details in Documents. The chatbot may check the specific recorded reason only after Laravel verifies the authenticated client's ownership and the document's current Rejected status; it never guesses the reason.

## 13.12 Can I submit a revised document?

Yes, when the Legal Affairs Office has made an authorized revision request. Open that document's conversation in Messages and use its revision upload link. The system accepts a revision only while the matching request is open and stores it as a new version of the existing document. A new submission is a separate record; a Rejected document is not itself an open revision request.

## 13.13 Where can I ask questions about a document?

Use the associated conversation in Messages for an official response from Legal Affairs Office personnel. LexTrack Assistant can explain general procedures and display the latest status, an authorized LAO-number response, or an authorized name/title response from Laravel.

## 13.14 Does submission mean my document is approved?

No. Submission, acceptance, processing, and final approval are different stages.

## 13.15 How long will processing take?

Processing time depends on the document and the required actions. The assistant must not invent completion dates or service commitments.

## 13.16 Do I need a tracking number or QR code to ask the Client Portal assistant about my documents?

No QR code is needed. In the authenticated portal, provide the document's LAO number or its stored name/title to ask about that specific authorized document. You may also compare two to five documents by LAO number or compare the statuses of your recent documents. A Pending submission may not have an LAO number yet; use the Documents page, its stored name/title, or ask about the latest submitted document. Public QR-code tracking is a separate feature.

## 13.17 Can the assistant read my uploaded legal documents or private messages?

The chatbot does not send uploaded legal files, private messages, LAO numbers, document records, private inquiries, or private replies to OpenAI. Laravel performs authorized metadata checks and displays its response directly in the portal. The chatbot does not retrieve the contents of uploaded files or private messages. To read or summarize a private message, open Messages in the Client Portal.

## 13.18 Can a Pending submission be accepted, and how do revisions work?

A Pending submission becomes In Progress only after the Legal Affairs Office reviews and accepts it. Acceptance is not automatic or guaranteed. If a correction is requested, check Messages for the office's instructions. A revision upload is available only for an authorized open revision request and adds a version to the existing document. A corrected replacement for a Rejected submission must be submitted as a new record through Submit Document unless the Legal Affairs Office gives different instructions.

## 13.19 Can the assistant count my documents or check my messages?

Yes. Laravel can count your own documents by status and check whether an active, authorized Legal Affairs Office account has sent a message in a conversation linked to your own messaging-eligible document, where you are a participant. Counts and unread status, when requested, apply only to messages from those office accounts; unread status uses the per-user `message_reads` record. Laravel reads metadata only, never message bodies. Open Messages to read the conversation.

## 13.20 Can the assistant check my document request?

Yes. Laravel can check the latest authorized request or a request number supplied by the authenticated client. It can report the recorded Pending, Accepted, or Rejected status, whether the request is for a Soft copy or Original copy, verified soft-copy download availability, and a recorded pickup schedule for an Original copy. Pickup scheduling applies only to Original copies; the assistant must not invent dates or claim a download is available without a current Laravel check.

## 13.20 Which email should I use, and can the assistant confirm an email arrived?

Use your authorized Bicol University account ending in `@bicol-u.edu.ph` to log in. Some document notifications are configured for email and the Client Portal, but the assistant cannot confirm individual delivery or support for personal-email notifications. Revision instructions are provided in Messages.



# 14. Client Portal Assistant: Scope, Privacy, and Limitations

LexTrack Assistant is intended for authenticated clients. It complements Documents and Messages; it does not replace the Legal Affairs Office or its decisions.

## 14.1 Permitted General Assistance

The assistant may use the approved knowledge base to:

- Explain LexTrack's purpose, the Client Portal's features, and verified public information about the Legal Affairs Office.

- Guide clients through Submit Document and Request Document.

- Explain general tracking procedures, status definitions, and action types.

- Explain the process for document-specific messaging and requested revisions.

- Describe the types of in-app and email notifications documented in this guide.

- Answer general FAQs and explain verified document requirements.

These general questions may use OpenAI, but only after the application has ensured that the material being sent is suitable for external processing.

## 14.2 Document-Specific Assistance

Laravel supports the authenticated client's latest submitted document, lookup of a specific document by LAO number or stored name/title, status comparisons, and status counts for that client's records. It also supports read-only lookup of the client's document requests, including request status, copy type, verified soft-copy availability, and recorded original-copy pickup scheduling. For a numbered lookup, Laravel derives the client from the authenticated session, verifies the active Client account, and queries using both that user's ID and the exact identifier. A client-supplied number or name is a selector, not proof of authorization. If no authorized match exists, the response is generic and does not reveal whether another client's record has that number or name. After a successful lookup, a short-lived, user- and conversation-scoped record reference may resolve a follow-up, but it is never permanent authorization and every lookup rechecks ownership and permitted fields.

The chatbot's LAO-number response is limited by status:

- Pending: current status only.

- In Progress: status and recorded action type, if available.

- Outgoing: status, recorded destination, and date sent. The destination is not necessarily the current physical location.

- For Release: For Release only.

- Rejected: status and the recorded rejection reason when the authenticated client selects an authorized document and Laravel verifies that its current status is Rejected. Otherwise, provide status-specific guidance only.

- Archived: "Archived — Retained for Records."

Laravel selects only the status and the status-specific fields needed for that response. It returns the result directly to the portal interface. If a Pending document has not yet been assigned an LAO number, use the Documents page or the latest-submitted-document lookup.

## 14.3 Request Routing and Data Minimization

Laravel classifies requests before choosing a response path. LAO-number lookups, latest-document status requests, document-name lookups, document-request status/copy/pickup/download checks, comparisons, counts, rejection-reason checks, message availability/count/unread checks, requests to read or summarize a private message, email-delivery checks, acknowledgments, and other private or ambiguous inquiries are handled locally and are never sent to OpenAI. Message checks use metadata only and never retrieve a private message body. Every document and request query is scoped to the authenticated client's records and selects only the fields allowed for that response. If a record reference is ambiguous, Laravel can show minimal selectors for that client's own records and ask the client to choose. Confirmation and selection actions are scoped to the authenticated user and conversation, expire after a short period, and are cleared after completion, cancellation, or a topic change. Selecting a record triggers a new ownership and current-field check. Private record references and context are never included in an AI prompt.

For an approved general question, Laravel sends the client's current question so the assistant can answer that question directly from this guide. It may include only earlier general LexTrack exchanges held in the authenticated server session to understand a general follow-up. A private inquiry, private document context, identifier, or database response is never added to that context. Client-submitted history is not trusted or forwarded. Acknowledgments and private follow-ups that can be answered safely are handled locally.

Do not send LAO numbers, tracking tokens, private document descriptions, particulars, personal details, database results, uploaded files, private messages, or private chat history to an external provider. Internal security controls are enforced in Laravel and are not supplied as AI-agent knowledge. Keep chatbot history separate from official Messages and do not persist or log private content unnecessarily.

## 14.4 Access and Security Restrictions

The assistant and its Laravel endpoints must not:

- Allow one client to see another client's documents or account information.

- Reveal client or staff identities, confidential legal correspondence, internal notes, uploaded document contents, or private messages through general AI retrieval.

- Expose the complete document model when only a status or permitted field is required.

- Execute arbitrary SQL generated by the AI model.

- Accept, reject, approve, archive, delete, or alter documents.

- Change action types or carry out other administrative operations.

Authentication alone is not enough: the backend enforces the active Client role and document ownership for every lookup, then retrieves only the fields allowed for the current status. All document inquiry functions are read-only.

Message availability and counts include only messages from active, authorized Legal Affairs Office accounts in conversations where the authenticated client is a participant and the linked document belongs to that client and is available for messaging. Unread counts use the authenticated client's per-user read metadata. These functions select/count message IDs and read metadata only; they never read or return message bodies, attachments, or reactions.

## 14.5 Accuracy and Unavailable Information

The assistant must not invent requirements, official policies, processing times, statuses, rejection reasons, office locations, or transmission details.

If the document lookup fails, the assistant must report that the information is temporarily unavailable. If no authorized record matches, return the same generic message regardless of whether another client's record exists. Do not treat a missing optional field as proof that the whole document does not exist.

If a question is ambiguous, offer a limited list of the client's authorized documents and ask them to select one, or ask for an LAO number when no safe selector is available. Never guess which document they mean. A recorded "sent to" destination is not sufficient proof of current physical location if the document may have been returned or forwarded again.

Core Client Portal functions such as Submit Document, Request Document, Documents, and Messages should remain usable independently of the OpenAI API, subject to the application's own availability.

## 14.6 Official Legal Matters and Office Verification

The assistant provides general guidance, not an official legal opinion or an institutional decision. Refer questions requiring legal interpretation, confirmation of documentary requirements, or official action to the Legal Affairs Office. Do not present unapproved draft office information as verified.

## 15 Action Types

In LexTrack, action types indicate the specific handling, purpose, or required treatment of a document while it is being processed by the Legal Affairs Office.

Action types are different from document statuses. A document status shows the current stage of the document in the workflow, while an action type identifies the kind of action required or intended for the document.

### For Action
Indicates that the document requires an official action, response, or appropriate measure from the responsible office or personnel.

### For Comments
Indicates that the document is being circulated for comments, observations, recommendations, or feedback from the concerned office or personnel.

### For Endorsement
Indicates that the document is intended to be endorsed, forwarded, or recommended to another office, authority, or appropriate party for further consideration or action.

### For Filing
Indicates that the document is intended for filing, recording, or placement in the appropriate records for documentation and reference purposes.

### For Information
Indicates that the document is being provided for information, awareness, or reference of the concerned office or personnel, and may not necessarily require further action.

### For Legal Opinion
Indicates that the document requires legal review, analysis, or the preparation of a legal opinion by the Legal Affairs Office.

### For Review
Indicates that the document requires examination, assessment, or evaluation before further action or disposition can be made.

### For Signature
Indicates that the document is being routed for the signature or approval of an authorized signatory or official.
