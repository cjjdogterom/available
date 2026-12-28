"""Inhoud van de lijsten: modules, branches, vraag, aanbod, bedrijven en links.
Teksten met twee waarden staan er als (Nederlands, Engels).

LET OP: VRAAG, AANBOD en BEDRIJVEN zijn VOORBEELDEN. Vervang ze door echte gegevens en zet
VOORBEELD op False; dan verdwijnt de regel "Voorbeeldgegevens" van de site.
"""

VOORBEELD = True

# Dezelfde groepen, volgorde en namen als op de oude homepage.
GROEPEN = [
    ('log', ('Logistiek', 'Logistics'), [
        ('SD', 'Sales & Distribution (SD)'), ('MM', 'Materials Management (MM)'), ('PP', 'Production Planning (PP)'),
        ('QM', 'Quality Management (QM)'), ('PM', 'Plant Maintenance (PM)')]),
    ('fin', ('Financieel', 'Finance'), [
        ('FI', 'Financials (FI)'), ('CO', 'Controlling (CO)'), ('AM', 'Asset Management (AM)'), ('PS', 'Project Systems (PS)')]),
    ('hr', ('Personeel', 'People'), [('HR', 'Human Resources (HR)')]),
    ('tech', ('Techniek', 'Technology'), [('ABAP', 'ABAP'), ('BC', 'Basis Components (BC)')]),
    ('nieuw', ('Nieuwe producten', 'New products'), [
        ('S4', 'S/4HANA'), ('CRM', 'Customer Relationship Management (CRM)'), ('BW', 'Business Intelligence (BW)'),
        ('APO', 'Supply Chain Management (APO)')]),
]

BRANCHES = [
    ('aerospace', 'Aerospace & Defense'), ('automotive', 'Automotive'), ('banking', 'Banking'), ('chemicals', 'Chemicals'),
    ('consumer', 'Consumer Products'), ('engineering', 'Engineering & Construction'), ('healthcare', 'Healthcare'),
    ('education', 'Higher Education & Research'), ('hightech', 'High Tech'), ('insurance', 'Insurance'), ('media', 'Media'),
    ('mill', 'Mill Products'), ('oilgas', 'Oil & Gas'), ('pharma', 'Pharmaceuticals'), ('public', 'Public Sector'),
    ('retail', 'Retail'), ('service', 'Service Provider'), ('telecom', 'Telecommunications'),
    ('transport', 'Transportation'), ('utilities', 'Utilities'),
]

VORMEN = [
    ('freelance', ('Freelance', 'Freelance')),
    ('vast', ('Vast dienstverband', 'Permanent employment')),
    ('tijdelijk', ('Tijdelijk dienstverband', 'Fixed-term employment')),
]

ERVARING = [('0-2', ('Tot 2 jaar', 'Up to 2 years')), ('2-5', ('2 tot 5 jaar', '2 to 5 years')), ('5+', ('Meer dan 5 jaar', 'More than 5 years'))]

AANTALLEN = [('25', ('Tot 25', 'Up to 25')), ('50', ('25 tot 50', '25 to 50')), ('100', ('50 tot 100', '50 to 100')),
             ('200', ('100 tot 200', '100 to 200')), ('200+', ('Meer dan 200', 'More than 200'))]

PARTNERS = [
    ('global', ('Global Partner', 'Global Partner')), ('implementatie', ('Implementatiepartner', 'Implementation partner')),
    ('reseller', ('System Reseller', 'System reseller')), ('technology', ('Technology Partner', 'Technology partner')),
    ('onafhankelijk', ('Onafhankelijk', 'Independent')),
]

# van en tot zijn (jaar, maand); tot = None betekent zonder einddatum.
VRAAG = [
    dict(id='118', titel=('FI/CO voor een uitrol in vijf landen', 'FI/CO for a rollout in five countries'), plaats=('Eindhoven', 'Eindhoven'), van=(2027, 3), tot=(2028, 8), dagen=4, vorm=['freelance'], modules=['FI', 'CO'], branches=['hightech'], tekst=('Eén rekeningschema voor de groep, met lokale regels per land. U werkt mee van ontwerp tot en met de nazorg van het laatste land.', 'One chart of accounts for the group, with local rules for each country. You work on the programme from design to hypercare in the last country.')),
    dict(id='117', titel=('MM en EWM voor een centraal magazijn', 'MM and EWM for a central warehouse'), plaats=('Venlo', 'Venlo'), van=(2027, 4), tot=(2028, 3), dagen=5, vorm=['freelance', 'tijdelijk'], modules=['MM'], branches=['consumer', 'retail'], tekst=('Drie magazijnen gaan samen in één gebouw. U richt het magazijnbeheer in en begeleidt het overgangsweekend.', 'Three warehouses are moving into one building. You set up warehouse management and guide the cutover weekend.')),
    dict(id='115', titel=('Basisbeheer voor S/4HANA in drie regio’s', 'Basis operations for S/4HANA in three regions'), plaats=('Rotterdam en op afstand', 'Rotterdam and remote'), van=(2027, 2), tot=None, dagen=5, vorm=['vast'], modules=['BC', 'ABAP'], branches=['oilgas'], tekst=('Beheer van systemen in Europa, Azië en Noord-Amerika, inclusief upgrades en autorisaties.', 'Running systems in Europe, Asia and North America, including upgrades and authorisations.')),
    dict(id='114', titel=('PP en QM voor twee fabrieken', 'PP and QM for two plants'), plaats=('Geleen', 'Geleen'), van=(2027, 6), tot=(2028, 11), dagen=4, vorm=['freelance'], modules=['PP', 'QM'], branches=['chemicals'], tekst=('Productie per batch, met keuringen die nu nog in losse spreadsheets staan. Beide fabrieken gaan na elkaar over.', 'Batch production, with inspections that still live in separate spreadsheets. The two plants move over one after the other.')),
    dict(id='112', titel=('Salaris en SuccessFactors voor 2.200 mensen', 'Payroll and SuccessFactors for 2,200 people'), plaats=('Amsterdam', 'Amsterdam'), van=(2027, 3), tot=(2027, 12), dagen=3, vorm=['tijdelijk'], modules=['HR'], branches=['banking'], tekst=('De personeelsadministratie gaat naar SuccessFactors, de salarisrun blijft voorlopig in HCM. U zorgt dat beide aansluiten.', 'HR administration moves to SuccessFactors while payroll stays in HCM for now. You make sure the two line up.')),
    dict(id='111', titel=('Stamdata voor de overstap naar S/4HANA', 'Master data for the move to S/4HANA'), plaats=('Antwerpen', 'Antwerp'), van=(2027, 1), tot=(2027, 10), dagen=4, vorm=['freelance'], modules=['S4'], branches=['pharma'], tekst=('Klanten en leveranciers samenvoegen tot business partners en proefladen tot de cijfers kloppen.', 'Merging customers and vendors into business partners, with trial loads until the figures are right.')),
    dict(id='109', titel=('SD met e-facturatie in vier landen', 'SD with e-invoicing in four countries'), plaats=('Zwolle', 'Zwolle'), van=(2027, 5), tot=(2028, 4), dagen=4, vorm=['freelance', 'tijdelijk'], modules=['SD'], branches=['retail', 'consumer'], tekst=('Prijsafspraken per land en facturen die aan elk nationaal systeem voldoen, te beginnen met Polen en Duitsland.', 'Pricing agreements per country and invoices that meet each national system, starting with Poland and Germany.')),
    dict(id='106', titel=('Planning met IBP voor acht distributiecentra', 'IBP planning for eight distribution centres'), plaats=('Tilburg', 'Tilburg'), van=(2027, 9), tot=(2028, 8), dagen=3, vorm=['freelance'], modules=['APO', 'SD'], branches=['transport'], tekst=('De vraagplanning staat nu in APO. U zet die over naar IBP en leert de planners ermee werken.', 'Demand planning currently runs in APO. You move it to IBP and teach the planners to use it.')),
]

AANBOD = [
    dict(id='204', titel=('FI/CO-consultant met vier internationale uitrollen', 'FI/CO consultant with four international rollouts'), ervaring='5+', van=(2027, 2), dagen=4, vorm=['freelance'], modules=['FI', 'CO', 'AM', 'PS'], branches=['hightech', 'chemicals'], cert=('Ja, financiële administratie in S/4HANA', 'Yes, financial accounting in S/4HANA'), projecten=[('2023 tot 2026: groepsontwerp en livegang in vier landen, hightech', '2023 to 2026: group design and go-live in four countries, high tech'), ('2020 tot 2023: intercompany en maandafsluiting, chemie', '2020 to 2023: intercompany and month-end close, chemicals')], opleiding=('Bedrijfseconomie', 'Business economics')),
    dict(id='201', titel=('Logistiek consultant, van inkoop tot magazijn', 'Logistics consultant, from procurement to warehouse'), ervaring='5+', van=(2027, 4), dagen=5, vorm=['freelance', 'vast'], modules=['MM'], branches=['consumer', 'retail'], cert=('Ja, magazijnbeheer', 'Yes, warehouse management'), projecten=[('2024 tot 2026: twee magazijnen naar EWM, retail', '2024 to 2026: two warehouses to EWM, retail'), ('2021 tot 2024: centrale inkoopcontracten, consumentengoederen', '2021 to 2024: central purchasing contracts, consumer products')], opleiding=('Logistiek management', 'Logistics management')),
    dict(id='198', titel=('Basisbeheerder voor S/4HANA in de cloud', 'Basis administrator for S/4HANA in the cloud'), ervaring='5+', van=(2027, 1), dagen=5, vorm=['vast', 'freelance'], modules=['BC', 'ABAP'], branches=['oilgas', 'utilities'], cert=('Ja, systeembeheer', 'Yes, system administration'), projecten=[('2022 tot 2026: overstap van eigen servers naar de cloud, nutsbedrijf', '2022 to 2026: move from own servers to the cloud, utilities'), ('2018 tot 2022: beheer van negen systemen, olie en gas', '2018 to 2022: running nine systems, oil and gas')], opleiding=('Technische informatica', 'Computer engineering')),
    dict(id='196', titel=('Productie en kwaliteit in de procesindustrie', 'Production and quality in process industries'), ervaring='5+', van=(2027, 5), dagen=4, vorm=['freelance'], modules=['PP', 'QM', 'PM'], branches=['chemicals', 'pharma'], cert=('Nee', 'No'), projecten=[('2023 tot 2026: batchproductie en keuringen, farmacie', '2023 to 2026: batch production and inspections, pharmaceuticals'), ('2019 tot 2023: onderhoudsplanning voor drie fabrieken, chemie', '2019 to 2023: maintenance planning for three plants, chemicals')], opleiding=('Chemische technologie', 'Chemical engineering')),
    dict(id='193', titel=('Salaris en SuccessFactors, Nederland en België', 'Payroll and SuccessFactors, Netherlands and Belgium'), ervaring='5+', van=(2027, 3), dagen=3, vorm=['tijdelijk', 'freelance'], modules=['HR'], branches=['banking', 'public'], cert=('Ja, SuccessFactors', 'Yes, SuccessFactors'), projecten=[('2024 tot 2026: personeelsadministratie naar SuccessFactors, bank', '2024 to 2026: HR administration to SuccessFactors, banking'), ('2021 tot 2024: salarisrun voor twee landen, publieke sector', '2021 to 2024: payroll for two countries, public sector')], opleiding=('Personeel en arbeid', 'Human resources')),
    dict(id='190', titel=('ABAP-ontwikkelaar die maatwerk opruimt', 'ABAP developer who clears out custom code'), ervaring='5+', van=(2027, 2), dagen=5, vorm=['freelance'], modules=['ABAP', 'S4'], branches=['automotive', 'engineering'], cert=('Ja, ABAP', 'Yes, ABAP'), projecten=[('2025 tot 2026: 538 eigen programma’s beoordeeld, automotive', '2025 to 2026: 538 custom programs assessed, automotive'), ('2021 tot 2025: koppelingen herbouwd, engineering', '2021 to 2025: interfaces rebuilt, engineering')], opleiding=('Informatica', 'Computer science')),
    dict(id='187', titel=('Datamigratie naar S/4HANA', 'Data migration to S/4HANA'), ervaring='2-5', van=(2027, 1), dagen=4, vorm=['freelance', 'tijdelijk'], modules=['S4', 'BW'], branches=['pharma', 'healthcare'], cert=('Nee', 'No'), projecten=[('2025 tot 2026: vijf proefladingen en livegang, farmacie', '2025 to 2026: five trial loads and go-live, pharmaceuticals'), ('2023 tot 2025: dubbele leveranciers opgeschoond, gezondheidszorg', '2023 to 2025: duplicate vendors cleaned up, healthcare')], opleiding=('Informatiekunde', 'Information science')),
    dict(id='183', titel=('Verkoop en e-facturatie in Europa', 'Sales and e-invoicing across Europe'), ervaring='5+', van=(2027, 6), dagen=4, vorm=['freelance'], modules=['SD', 'CRM'], branches=['retail', 'consumer'], cert=('Ja, verkoop en distributie', 'Yes, sales and distribution'), projecten=[('2024 tot 2026: e-facturatie in drie landen, retail', '2024 to 2026: e-invoicing in three countries, retail'), ('2019 tot 2024: prijsafspraken voor de groep, consumentengoederen', '2019 to 2024: group pricing agreements, consumer products')], opleiding=('Commerciële economie', 'Commercial economics')),
    dict(id='180', titel=('Ketenplanner met IBP en transport', 'Supply chain planner with IBP and transport'), ervaring='5+', van=(2027, 8), dagen=3, vorm=['freelance'], modules=['APO', 'SD', 'PP'], branches=['transport', 'consumer'], cert=('Ja, IBP', 'Yes, IBP'), projecten=[('2023 tot 2026: overstap van APO naar IBP, transport', '2023 to 2026: move from APO to IBP, transportation'), ('2020 tot 2023: productieplanning, consumentengoederen', '2020 to 2023: production planning, consumer products')], opleiding=('Technische bedrijfskunde', 'Industrial engineering')),
]

BEDRIJVEN = [
    dict(id='46', titel=('Voorbeeldbedrijf Zuid', 'Sample company South'), plaats=('Eindhoven', 'Eindhoven'), aantal='200', partner='global', web='www.example.com', modules=['FI', 'CO', 'PP', 'S4'], branches=['hightech', 'automotive', 'engineering', 'aerospace'], tekst=('Uitrol van een groepsontwerp naar meerdere landen.', 'Rolls out a group design to several countries.')),
    dict(id='45', titel=('Voorbeeldbedrijf West', 'Sample company West'), plaats=('Rotterdam', 'Rotterdam'), aantal='200+', partner='implementatie', web='www.example.com', modules=['MM', 'PM', 'BC', 'S4'], branches=['oilgas', 'chemicals', 'transport'], tekst=('Onderhoud en inkoop voor de procesindustrie.', 'Maintenance and procurement for process industries.')),
    dict(id='44', titel=('Voorbeeldbedrijf Oost', 'Sample company East'), plaats=('Zwolle', 'Zwolle'), aantal='50', partner='onafhankelijk', web='', modules=['SD', 'MM', 'CRM'], branches=['retail', 'consumer', 'mill'], tekst=('Webwinkels, magazijnen en facturatie.', 'Web shops, warehouses and invoicing.')),
    dict(id='43', titel=('Voorbeeldbedrijf Noord', 'Sample company North'), plaats=('Groningen', 'Groningen'), aantal='100', partner='implementatie', web='', modules=['HR', 'FI'], branches=['public', 'healthcare', 'education', 'utilities'], tekst=('Personeel, salaris en financiën voor publieke organisaties.', 'HR, payroll and finance for public organisations.')),
    dict(id='42', titel=('Voorbeeldbedrijf Randstad', 'Sample company Randstad'), plaats=('Amsterdam', 'Amsterdam'), aantal='100', partner='technology', web='', modules=['FI', 'BW', 'HR'], branches=['banking', 'insurance', 'service', 'media', 'telecom'], tekst=('Rapportage en verslaggeving voor banken en verzekeraars.', 'Reporting and disclosure for banks and insurers.')),
    dict(id='41', titel=('Voorbeeldbedrijf Vlaanderen', 'Sample company Flanders'), plaats=('Antwerpen', 'Antwerp'), aantal='25', partner='onafhankelijk', web='', modules=['S4', 'QM'], branches=['pharma', 'chemicals'], tekst=('Stamdata en datamigratie voor de farmacie.', 'Master data and data migration for pharmaceuticals.')),
]


# Indeling van de oude linkspagina: onderwerp, links, opmerking. De bestemmingen zijn vervangen door wat er nu bestaat.
LINKS = [
    ('SAP.com', [
        ('https://www.sap.com/index.html', 'SAP.com', ('De internationale site', 'The international site'))]),
    (('SAP-sites', 'SAP sites'), [
        ('https://www.sap.com/netherlands/index.html', ('SAP Nederland', 'SAP Netherlands'), ('Producten, contact en evenementen', 'Products, contact and events')),
        ('https://www.sap.com/belgie/index.html', ('SAP België', 'SAP Belgium'), ('In het Nederlands', 'In Dutch'))]),
    ('SAP for Me', [
        ('https://me.sap.com/', 'SAP for Me', ('Opvolger van SAPNet, inloggen nodig', 'Successor to SAPNet, sign-in required'))]),
    (('Nieuwsgroepen', 'Newsgroups'), [
        ('https://community.sap.com/', 'SAP Community', ('Vragen stellen aan andere gebruikers', 'Put questions to other users'))]),
    (('Nieuws', 'News'), [
        ('https://news.sap.com/', 'SAP News Center', ('Het laatste nieuws van SAP', 'The latest news from SAP')),
        ('https://roadmaps.sap.com/', 'SAP Road Maps', ('Wat er per product aankomt', 'What is coming for each product'))]),
    (('Vragen en antwoorden', 'Questions and answers'), [
        ('https://help.sap.com/docs/', 'SAP Help Portal', ('Alle officiële documentatie', 'All official documentation'))]),
    (('Boeken', 'Books'), [
        ('https://www.sap-press.com/', 'SAP PRESS', ('Boeken per module', 'Books for each module'))]),
    (('Cursussen', 'Courses'), [
        ('https://learning.sap.com/', 'SAP Learning', ('Cursussen en certificering', 'Courses and certification'))]),
    (('Andere sites', 'Other sites'), [
        ('https://www.vnsg.nl/', 'VNSG', ('Gebruikersvereniging in Nederland', 'User group in the Netherlands')),
        ('https://www.sapience.be/', 'SAPience.be', ('Gebruikersvereniging in België en Luxemburg', 'User group in Belgium and Luxembourg')),
        ('https://dsag.de/', 'DSAG', ('Gebruikersvereniging in Duitsland, Oostenrijk en Zwitserland', 'User group in Germany, Austria and Switzerland')),
        ('https://www.asug.com/', 'ASUG', ('Gebruikersvereniging in Noord-Amerika', 'User group in North America'))]),
]
