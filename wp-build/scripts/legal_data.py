"""Wording of the old site's legal pages (www.microteceng.com.au), copied as published on
11 Dec 2026. Only the layout padding (runs of &nbsp; that lined up clause numbers) is dropped;
typos are kept as the client wrote them, for the client to decide on.

Section = (heading or None, [block, ...]); block = ('p', html) | ('ul', [html, ...])
          | ('cl', '2.1', html) clause | ('sub', '(a)', html) sub-clause | ('cont', html) clause follow-on.
"""

PRIVACY = [
    (None, [
        ('p', 'This privacy policy sets out how we uses and protects any information that you give us when you use this website.'),
        ('p', 'We are committed to ensuring that your privacy is protected. Should we ask you to provide certain information by which you can be identified when using this website, then you can be assured that it will only be used in accordance with this privacy statement.'),
        ('p', 'We may change this policy from time to time by updating this page. You should check this page from time to time to ensure that you are happy with any changes.'),
    ]),
    ('What we collect', [
        ('p', 'We may collect the following information:'),
        ('ul', ['name and job title',
                'contact information including email address',
                'demographic information such as postcode, preferences and interests',
                'other information relevant to customer surveys and/or offers']),
    ]),
    ('What we do with the information we gather', [
        ('p', 'We require this information to understand your needs and provide you with a better service, and in particular for the following reasons:'),
        ('ul', ['Internal record keeping.',
                'We may use the information to improve our products and services.',
                'We may periodically send promotional emails about new products, special offers or other information which we think you may find interesting using the email address which you have provided.',
                'From time to time, we may also use your information to contact you for market research purposes. We may contact you by email, phone, fax or mail. We may use the information to customise the website according to your interests.']),
    ]),
    ('Security', [
        ('p', 'We are committed to ensuring that your information is secure. In order to prevent unauthorised access or disclosure, we have put in place suitable physical, electronic and managerial procedures to safeguard and secure the information we collect online.'),
    ]),
    ('How we use cookies', [
        ('p', 'A cookie is a small file which asks permission to be placed on your computer\'s hard drive. Once you agree, the file is added and the cookie helps analyse web traffic or lets you know when you visit a particular site. Cookies allow web applications to respond to you as an individual. The web application can tailor its operations to your needs, likes and dislikes by gathering and remembering information about your preferences.'),
        ('p', 'We use traffic log cookies to identify which pages are being used. This helps us analyse data about webpage traffic and improve our website in order to tailor it to customer needs. We only use this information for statistical analysis purposes and then the data is removed from the system.'),
        ('p', 'Overall, cookies help us provide you with a better website by enabling us to monitor which pages you find useful and which you do not. A cookie in no way gives us access to your computer or any information about you, other than the data you choose to share with us.'),
        ('p', 'You can choose to accept or decline cookies. Most web browsers automatically accept cookies, but you can usually modify your browser setting to decline cookies if you prefer. This may prevent you from taking full advantage of the website.'),
    ]),
    ('Links to other websites', [
        ('p', 'Our website may contain links to other websites of interest. However, once you have used these links to leave our site, you should note that we do not have any control over that other website. Therefore, we cannot be responsible for the protection and privacy of any information which you provide whilst visiting such sites and such sites are not governed by this privacy statement. You should exercise caution and look at the privacy statement applicable to the website in question.'),
    ]),
    ('Controlling your personal information', [
        ('p', 'You may choose to restrict the collection or use of your personal information in the following ways:'),
        ('ul', ['whenever you are asked to fill in a form on the website, look for the box that you can click to indicate that you do not want the information to be used by anybody for direct marketing purposes',
                'if you have previously agreed to us using your personal information for direct marketing purposes, you may change your mind at any time by writing to or emailing us.']),
        ('p', 'We will not sell, distribute or lease your personal information to third parties unless we have your permission or are required by law to do so. We may use your personal information to send you promotional information about third parties which we think you may find interesting if you tell us that you wish this to happen.'),
        ('p', 'If you believe that any information we are holding on you is incorrect or incomplete, please write to or email us as soon as possible at the above address. We will promptly correct any information found to be incorrect.'),
    ]),
]

TERMS_OF_USE = [
    (None, [
        ('p', 'Welcome to our website. If you continue to browse and use this website, you are agreeing to comply with and be bound by the following terms and conditions of use, which together with our privacy policy govern our relationship with you in relation to this website. If you disagree with any part of these terms and conditions, please do not use our website.'),
        ('p', 'The use of this website is subject to the following terms of use:'),
        ('ul', ['The content of the pages of this website is for your general information and use only. It is subject to change without notice.',
                'Neither we nor any third parties provide any warranty or guarantee as to the accuracy, timeliness, performance, completeness or suitability of the information and materials found or offered on this website for any particular purpose. You acknowledge that such information and materials may contain inaccuracies or errors and we expressly exclude liability for any such inaccuracies or errors to the fullest extent permitted by law.',
                'Your use of any information or materials on this website is entirely at your own risk, for which we shall not be liable. It shall be your own responsibility to ensure that any products, services or information available through this website meet your specific requirements.',
                'This website contains material which is owned by or licensed to us. This material includes, but is not limited to, the design, layout, look, appearance and graphics. Reproduction is prohibited other than in accordance with the copyright notice, which forms part of these terms and conditions.',
                'All trademarks reproduced in this website, which are not the property of, or licensed to the operator, are acknowledged on the website.',
                'Unauthorised use of this website may give rise to a claim for damages and/or be a criminal offence.',
                'From time to time, this website may also include links to other websites. These links are provided for your convenience to provide further information. They do not signify that we endorse the website(s). We have no responsibility for the content of the linked website(s).',
                'Your use of this website and any dispute arising out of such use of the website is subject to the laws of Australia.']),
    ]),
]

TRADING = [
    (None, [
        ('p', '<strong>TRADING TERMS AND CONDITIONS</strong><br><strong>EMTON PTY LTD T/AS MICROTEC ENGINEERING</strong>'),
        ('p', 'PART 2: TERMS AND CONDITIONS OF TRADE'),
    ]),
    ('1. Definitions', [
        ('p', 'In these conditions:'),
        ('p', '<strong><em>“Agreement”</em></strong> means any agreement entered into for the provision of goods or services by Microtec Engineering to the Customer;'),
        ('p', '<strong><em>"Customer"</em></strong> means a person, firm or corporation, jointly and severally if there is more than one, acquiring goods or services;'),
        ('p', '<strong><em>"goods"</em></strong> means goods supplied by Microtec Engineering to the Customer;'),
        ('p', '<strong><em>“GST”</em></strong> means the Goods and Services tax as defined in <em>A New Tax System (Goods and Services Tax) Act</em> 1999 as amended;'),
        ('p', '<strong><em>"Intellectual Property"</em></strong> means all patents, copyright, trade marks, designs, specifications, drawings and instruction manuals (whether registrable or not) owned or licensed by Microtec Engineering in respect of the goods or services;'),
        ('p', '<strong><em>"Machinery"</em></strong> means any goods, machinery or equipment provided by the Customer to Microtec Engineering for the purpose of providing the services;'),
        ('p', '<strong><em>“Microtec Engineering”</em></strong> means Emton Pty Ltd (ACN 103 309 253) trading as Microtec Engineering;'),
        ('p', '<strong><em>"Price List"</em></strong> means any price list issued by Microtec Engineering from time to time in relation to the price payable for the goods or services;'),
        ('p', '<strong><em>"Quotation"</em></strong> means any written quote provided by Microtec Engineering to the Customer concerning the proposed supply of goods or services;'),
        ('p', '<strong><em>"services"</em></strong> means any installation, maintenance, repair, commissioning, certification and any other services performed by Microtec Engineering; and'),
        ('p', '<strong><em>"Terms"</em></strong> means these Terms and Conditions of Trade.'),
    ]),
    ('2. Basis of Agreement', [
        ('cl', '2.1', 'Unless otherwise agreed in writing, the Terms apply exclusively to every Agreement and cannot be varied or displaced by other terms.'),
        ('cl', '2.2', 'Any Quotation provided by Microtec Engineering to the Customer concerning the proposed supply of goods or services is valid for 14 days, is an invitation to treat only and is subject to the Customer offering to enter into an Agreement and accepting these Terms.'),
        ('cl', '2.3', 'The Terms may include additional terms in Microtec Engineering\'s Quotation.'),
        ('cl', '2.4', 'The Agreement is accepted by Microtec Engineering when Microtec Engineering confirms its acceptance of an order from the Customer in writing or electronic means or provides the Customer with the goods or commences the services.'),
        ('cl', '2.5', 'Microtec Engineering may refuse to accept any order.'),
        ('cl', '2.6', 'It is the Customer’s responsibility to provide Microtec Engineering with its specific requirements in relation to the goods or services.'),
        ('cl', '2.7', 'Microtec Engineering may vary or amend these Terms by written notice to the Customer at any time. Any variations or amendments will apply to orders made by the Customer after the date of notice.'),
    ]),
    ('3. Pricing', [
        ('cl', '3.1', 'Unless otherwise agreed in writing, prices specified for the supply of goods or services in any Quotation, verbally or in a Price List exclude GST and any other taxes or duties imposed on or in relation to the goods or services. In addition to payment of the price of the goods and services, the Customer must pay any GST and any other taxes or duties imposed on the goods or services, at their current prevailing rates.'),
        ('cl', '3.2', 'Where no Quotation is provided, prices for goods and services are set in accordance with Microtec Engineering’s prevailing Price List, which is subject to change from time to time. The price payable for the goods and services is the price applicable at the date of delivery of the goods or performance of the services.'),
        ('cl', '3.3', 'If:'),
        ('sub', '(a)', 'the Customer requests any variation to an Agreement; or'),
        ('sub', '(b)', 'there is any change in Microtec Engineering\'s costs incurred in relation to the goods or services,'),
        ('cont', 'then Microtec Engineering may adjust the price to account for the variation, by notifying the Customer.'),
    ]),
    ('4. Payment', [
        ('cl', '4.1', 'Unless otherwise agreed in writing, payment for the goods and services must be made immediately upon completion of the services or upon notification that the goods are ready for collection.'),
        ('cl', '4.2', 'If credit is offered, payment is due in full within 30 days of invoice date.'),
        ('cl', '4.3', 'Payment must be made to Microtec Engineering without any deduction or set-off.'),
        ('cl', '4.4', 'Payment by cheque is not deemed made until the proceeds of the cheque have cleared.'),
        ('cl', '4.5', 'Microtec Engineering reserves the right in its sole discretion to revoke or amend the Customer\'s payment terms immediately upon giving the Customer written notice.'),
    ]),
    ('5. Payment Default', [
        ('cl', '5.1', 'If the Customer defaults in payment by the due date of any amount payable to Microtec Engineering, then all money which would become payable by the Customer to Microtec Engineering at a later date on any account, becomes immediately due and payable without the requirement of any notice to the Customer, and Microtec Engineering may, without prejudice to any other remedy available to it:'),
        ('sub', '(a)', 'claim a general lien over all or any of the Machinery in Microtec Engineering\'s possession, and subject to giving 30 days written notice to the Customer, sell the property by private treaty or public auction whichever Microtec Engineering in its sole discretion deems appropriate and allocate the proceeds to the repayment of its costs and expenses and any other sum due and payable by the Customer to Microtec Engineering;'),
        ('sub', '(b)', 'charge the Customer interest on any sum due at the prevailing rate pursuant to the <em>Penalty Interest Rates Act 1983 (Vic)</em> plus 4% for the period from the due date until the date of payment in full;'),
        ('sub', '(c)', 'charge the Customer for, and the Customer must indemnify Microtec Engineering from, all costs and expenses (including legal costs and expenses on an indemnity basis and all storage charges) incurred by it resulting from the default, in taking action to enforce compliance with the Terms, to recover any goods or to recover any sum due;'),
        ('sub', '(d)', 'cease or suspend for such period as Microtec Engineering thinks fit, supply of any further goods or services to the Customer;'),
        ('sub', '(e)', 'by written notice to the Customer, terminate any Agreement so far as unperformed by Microtec Engineering;'),
        ('cont', 'without effect on Microtec Engineering\'s accrued rights under any Agreement.'),
        ('cl', '5.2', 'Clauses 5.1(d) and (e) may also be relied upon, at Microtec Engineering\'s option where the Customer becomes bankrupt, enters into any scheme of arrangement with its creditors or has an administrator or similar functionary appointed in respect of its assets.'),
    ]),
    ('6. Passing of Property', [
        ('cl', '6.1', 'Until Microtec Engineering receives full payment in cleared funds for all goods and services supplied by it to the Customer, as well as all other amounts owing to Microtec Engineering by the Customer:'),
        ('sub', '(a)', 'title and property in all goods remain vested in Microtec Engineering and do not pass to the Customer;'),
        ('sub', '(b)', 'the Customer must hold the goods as fiduciary bailee and agent for Microtec Engineering;'),
        ('sub', '(c)', 'the Customer must keep the goods separate from its goods and maintain Microtec Engineering\'s labelling and packaging;'),
        ('sub', '(d)', 'the Customer is required to hold the proceeds of any sale of the goods, or any Machinery incorporating the goods, on trust for Microtec Engineering in a separate account however failure to do so will not affect the Customer\'s obligation to deal with the proceeds as trustee; and'),
        ('sub', '(e)', 'Microtec Engineering may without notice, enter any premises where it suspects the goods may be and remove them, notwithstanding that they may have been attached to other goods, machinery or equipment not the property of Microtec Engineering, and for this purpose the Customer irrevocably licences Microtec Engineering to enter such premises and also indemnifies Microtec Engineering from and against all costs, claims, demands or actions by any party arising from such action.'),
        ('cl', '6.2', 'Microtec Engineering retains a lien over all and any Machinery until full payment in cleared funds is received by Microtec Engineering for all services supplied and works carried out upon any Machinery.'),
    ]),
    ('7. Service Conditions', [
        ('cl', '7.1', 'The Customer must ensure that Microtec Engineering, its sub-contractors, employees and agents have full and safe access to the Customer\'s premises and work site and any necessary equipment, materials and information. Microtec Engineering may, in its discretion and without liability to the Customer, refuse to provide the services if conditions are not work safe.'),
    ]),
    ('8. Performance of Agreement', [
        ('cl', '8.1', 'Any period or date for delivery of goods or performance of services stated by Microtec Engineering is intended as an estimate only and is not a contractual commitment. Microtec Engineering will use its reasonable endeavours to meet any estimated dates for delivery of the goods or completion of the services.'),
    ]),
    ('9. Risk and Insurance', [
        ('cl', '9.1', 'All risk and insurance responsibility for theft, damage or otherwise:'),
        ('sub', '(a)', 'in relation to the goods, passes to the Customer immediately upon the goods being made available for collection from Microtec Engineering\'s premises.'),
        ('sub', '(b)', 'in relation to the Machinery, remains with the Customer at all times.'),
        ('cl', '9.2', 'The Customer assumes all risk and liability for loss, damage or injury to persons or to property of the Customer, or third parties arising out of the use or possession of any of the goods or services supplied by Microtec Engineering.'),
    ]),
    ('10. Acknowledgments', [
        ('cl', '10.1', 'The Customer acknowledges that:'),
        ('sub', '(a)', 'it has not relied on any service involving skill and judgment, or on any advice, recommendation, information or assistance provided by Microtec Engineering in relation to the goods or services or their use or application.'),
        ('sub', '(b)', 'any description of the goods or services provided in a Quotation, Price List or invoice is given by way of identification only and does not constitute a contract of sale by description.'),
    ]),
    ('11. Liability', [
        ('cl', '11.1', 'Except as specifically set out in the Terms or contained in any warranty statement provided with the goods or services, any term, condition or warranty in respect of the quality, merchantability, fitness for purpose, condition, description, assembly, manufacture, design or performance of the goods or services, whether implied by statute, common law, trade usage, custom or otherwise, is expressly excluded.'),
        ('cl', '11.2', 'Replacement or repair of the goods or re-supply of the services is the absolute limit of Microtec Engineering\'s liability howsoever arising under or in connection with the supply of the goods or services or the Customer\'s or any third party\'s use of, storage or other dealings with the goods or services.'),
        ('cl', '11.3', 'Microtec Engineering is not liable for any indirect or consequential losses or expenses suffered by the Customer or any third party, howsoever caused, including but not limited to loss of turnover, profits, business or goodwill or any liability to any other party.'),
        ('cl', '11.4', 'Microtec Engineering is not liable for any loss or damage suffered by the Customer where Microtec Engineering has failed to deliver goods or services, fails meet any delivery date or cancels or suspends the supply of goods or services.'),
        ('cl', '11.5', 'Nothing in the Terms is to be interpreted as excluding, restricting or modifying or having the effect of excluding, restricting or modifying the application of any State or Federal legislation applicable to the sale of goods which cannot be excluded, restricted or modified.'),
        ('cl', '11.6', 'Microtec Engineering will have no liability whatsoever under these Terms to the extent that such fulfilment is prevented by circumstances beyond its reasonable control including but without limitation to industrial disputes, strikes, lockouts, accident, breakdown, import or export restrictions, acts of God, acts of terrorism, or acts of war. Should an event of force majeure occur Microtec Engineering may terminate the Agreement by giving written notice to the Customer.'),
    ]),
    ('12. Certification services', [
        ('cl', '12.1', 'Microtec Engineering\'s certification services are provided on the basis of information and materials supplied by the Customer. Microtec Engineering is not liable to the Customer for any errors, defects or omissions in the certification services, or for any resulting loss or damage, where the error or damage is caused by incorrect or incomplete information supplied by the Customer.'),
        ('cl', '12.2', 'Microtec Engineering is not liable in connection with certification services provided by any third party.'),
    ]),
    ('13. Removal/replacement of OEM safety system', [
        ('cl', '13.1', 'Where the Customer requests Microtec Engineering to fit an aftermarket system to any Machinery:'),
        ('sub', '(a)', 'the Customer acknowledges that it is aware and understands that the aftermarket system may reduce or remove the functionality of the Machierny\'s OEM safety features;'),
        ('sub', '(b)', 'the installation of the aftermarket system is carried out by Microtec Engineering at the Customer\'s own risk;'),
        ('sub', '(c)', 'the customer is responsible for satisfying itself that the aftermarket system is suitable for the Customer\'s use and provides sufficient safety features;'),
        ('sub', '(d)', 'Microtec Engineering makes no warranties or representations about the application, use, safety or suitability of the aftermarket system required by the Customer to be installed;'),
        ('sub', '(e)', 'the aftermarket system will be installed on the basis that the Customer has obtained all necessary permits and licenses required to use the Machinery and the aftermarket system;'),
        ('sub', '(f)', 'the Customer assumes all risk and responsibility relating to or arising from the selection and use of the aftermarket system and the Machinery to which it is fitted; and'),
        ('sub', '(g)', 'the Customer must indemnify and keep Microtec Engineering indemnified from and against any and all costs, actions, claims, demands, loss or damage arising from or in connection with the installation of the aftermarket system, its and the Machinery\'s use and operation, and any decreased safety functionality as a result of the installation.'),
    ]),
    ('14. Claims', [
        ('cl', '14.1', 'Subject to clause 14.2, Microtec Engineering will not be liable for any defects, shortages, damage or non-compliance with the specifications in the Agreement unless:'),
        ('sub', '(h)', 'the Customer notifies Microtec Engineering with full details within 7 days of delivery of the goods or completion of the services specifying the shortage or defect; and'),
        ('sub', '(i)', 'Microtec Engineering is given the opportunity inspect the goods or services and investigate the complaint before any further dealing.'),
        ('cl', '14.2', 'If the Customer fails to give the notice as required in clause 14.1, it is deemed to have accepted the goods and services and will be bound to pay for them.'),
        ('cl', '14.3', 'Where Microtec Engineering accepts any claim for defects, shortages, damage or non-compliance with the Agreement specifications, Microtec Engineering may, at its option, repair or replace the goods, re-supply the services or refund the price of the goods or services.'),
    ]),
    ('15. Intellectual Property', [
        ('cl', '15.1', 'The Customer acknowledges that it has no proprietary right or interest in the Intellectual Property.'),
        ('cl', '15.2', 'The Customer must not register or record or attempt to register or record anywhere in the world the Intellectual Property or any part of it or anything similar to it nor aid or abet anyone else to do so.'),
        ('cl', '15.3', 'Any Intellectual Property provided by Microtec Engineering to the Customer remains Microtec Engineering\'s exclusive property and must be returned to Microtec Engineering on demand and must not be copied or communicated to any third party without Microtec Engineering\'s express written consent.'),
    ]),
    ('16. Cancellation', [
        ('cl', '16.1', 'If, through circumstances beyond Microtec Engineering\'s control, it is unable to provide the goods or services, then Microtec Engineering may by written notice to the Customer, cancel the Customer\'s order (even if it has already been accepted).'),
        ('cl', '16.2', 'No purported cancellation or suspension of an order or any part of it by the Customer is binding on Microtec Engineering after that order has been accepted. However, if Microtec Engineering accepts the Customer\'s cancellation, Microtec Engineering may charge the Customer for the cost of any goods ordered or services commenced prior to the cancellation.'),
    ]),
    ('17. Miscellaneous', [
        ('cl', '17.1', 'The law of Victoria from time to time governs the Terms.'),
        ('cl', '17.2', 'Microtec Engineering\'s failure to enforce any of these Terms shall not be construed as a waiver of any of Microtec Engineering’s rights.'),
        ('cl', '17.3', 'If any of the Terms are unenforceable it shall be read down so as to be enforceable or, if it cannot be so read down, the term shall be severed from these Terms without affecting the enforceability of the remaining terms.'),
        ('cl', '17.4', 'A notice must be in writing and handed personally or sent by email, facsimile or prepaid mail to the last known address of the addressee. Notices sent by pre-paid post are deemed to be received upon posting. Notices sent by email or facsimile are deemed received on the sender\'s machine confirming transmission.'),
    ]),
]

RETURNS = [
    ('Returns:', [
        ('p', '<a href="/trading-terms-conditions/">As per trading Terms &amp; Conditions - Section 14. Claims</a>'),
    ]),
    ('WHERE do items need to be returned to?', [
        ('p', 'Do not return parts unless advised by Microtec to do so.'),
    ]),
    ('HOW do customers return items?', [
        ('p', 'If you find you have been supplied with the wrong product please call us immediately.'),
    ]),
    ('Instore return option?', [
        ('p', 'Items can be returned in person at our factory located at 16-18 Maxwell St, Dandenong.'),
    ]),
    ('Packing materials?', [
        ('p', 'Items need to be in orginal packaging for returns.'),
    ]),
]

SECURITY = [
    (None, [
        ('p', 'We take all reasonable steps to keep secure any information which we hold about you. Personal information may be stored both electronically on our computer system, and in hard-copy form. Firewalls, 2048 Bit v3 SSL encryption, passwords, anti-virus software and email filters act to protect all our electronic information.'),
        ('p', 'We do not store credit card information, we securely submit credit card information to our bank for processing.'),
    ]),
]
