<?php

namespace craft\contentmigrations;

use Craft;
use craft\db\Migration;
use craft\elements\Asset;
use craft\elements\Category;
use craft\elements\Entry;

/**
 * Seeds realistic Atlas Learning Academy content across all sections,
 * categories, globals, and assets.
 */
class m261220_000003_seed_atlas_content extends Migration
{
    private array $assets = [];
    private array $courseCats = [];
    private array $resourceCats = [];
    private array $announcementCats = [];
    private array $instructors = [];
    private array $courses = [];

    public function safeUp(): bool
    {
        $siteId = Craft::$app->getSites()->getPrimarySite()->id;
        $elements = Craft::$app->getElements();

        // 1. Index local assets from web/uploads into Media Library volume
        $this->seedAssets();

        // 2. Seed Category Groups
        $courseCatDefs = [
            'software-engineering' => ['Software Engineering', 'Architectural patterns, distributed systems, and modern engineering practices.', 'code', 'course-software-engineering.svg'],
            'data-science' => ['Data Science', 'Statistical modelling, machine learning foundations, and reproducible pipelines.', 'chart', 'course-data-science.svg'],
            'business-analytics' => ['Business Analytics', 'Decision intelligence, executive dashboards, and quantitative forecasting.', 'trend', 'course-business-analytics.svg'],
            'artificial-intelligence' => ['Artificial Intelligence', 'Applied foundation models, agentic workflows, and responsible AI deployment.', 'cpu', 'course-ai.svg'],
            'cloud-computing' => ['Cloud Computing', 'Resilient cloud infrastructure, containers, and multi-region operations.', 'cloud', 'course-cloud.svg'],
            'cybersecurity' => ['Cybersecurity', 'Zero-trust architecture, threat modelling, and enterprise security governance.', 'shield', 'course-cybersecurity.svg'],
            'business-and-management' => ['Business and Management', 'Strategic leadership, technology management, and international operations.', 'briefcase', 'course-management.svg'],
        ];
        foreach ($courseCatDefs as $slug => [$title, $desc, $icon, $img]) {
            $this->courseCats[$slug] = $this->upsertCategory('courseCategories', $slug, $title, [
                'shortDescription' => $desc,
                'categoryIcon' => $icon,
                'featuredImage' => $this->assetId($img),
            ], $siteId);
        }

        $resCatDefs = [
            'articles' => ['Articles', 'In-depth perspectives from Atlas faculty and industry practitioners.'],
            'tutorials' => ['Tutorials', 'Step-by-step technical walkthroughs and applied exercises.'],
            'guides' => ['Guides', 'Structured reference handbooks for teams and learners.'],
            'learning-materials' => ['Learning Materials', 'Downloadable syllabi, reading lists, and study frameworks.'],
        ];
        foreach ($resCatDefs as $slug => [$title, $desc]) {
            $this->resourceCats[$slug] = $this->upsertCategory('resourceCategories', $slug, $title, [
                'shortDescription' => $desc,
            ], $siteId);
        }

        $annCatDefs = [
            'academy-announcements' => ['Academy Announcements', 'Official news from Atlas Learning Academy.'],
            'upcoming-programmes' => ['Upcoming Programmes', 'New cohorts and curriculum launches.'],
            'institutional-updates' => ['Institutional Updates', 'Faculty appointments, partnerships, and campus news.'],
            'application-deadlines' => ['Application Deadlines', 'Key admissions dates and cohort cut-offs.'],
        ];
        foreach ($annCatDefs as $slug => [$title, $desc]) {
            $this->announcementCats[$slug] = $this->upsertCategory('announcementCategories', $slug, $title, [
                'shortDescription' => $desc,
            ], $siteId);
        }

        // 3. Seed Instructors
        $instructorDefs = [
            'dr-elena-vance' => [
                'title' => 'Dr. Elena Vance',
                'professionalTitle' => 'Dean of Computing & Principal Software Architect',
                'img' => 'instructor-elena.svg',
                'shortDescription' => 'Leads software engineering and distributed systems curricula with 16 years in enterprise architecture.',
                'biography' => '<p>Dr. Elena Vance directs the School of Computing at Atlas Learning Academy. Prior to joining Atlas, she served as Principal Systems Architect for international financial clearing platforms across London and Zurich.</p><p>Her teaching focuses on resilient distributed systems, domain-driven design, and engineering leadership for scaling technical organisations.</p>',
                'qualifications' => [
                    ['col1' => 'PhD in Computer Science', 'col2' => 'ETH Zurich'],
                    ['col1' => 'MSc in Distributed Systems', 'col2' => 'Imperial College London'],
                ],
                'areasOfExpertise' => [
                    ['col1' => 'Distributed Systems Architecture'],
                    ['col1' => 'Domain-Driven Design'],
                    ['col1' => 'High-Availability Engineering'],
                ],
                'experienceSummary' => '<p>16+ years architecting fault-tolerant platforms, mentoring senior engineering leaders, and advising technology teams across Europe and North America.</p>',
                'linkedinUrl' => 'https://www.linkedin.com',
            ],
            'prof-marcus-okafor' => [
                'title' => 'Prof. Marcus Okafor',
                'professionalTitle' => 'Chair of Data Science & Applied Intelligence',
                'img' => 'instructor-marcus.svg',
                'shortDescription' => 'Specialises in statistical machine learning, causal inference, and production AI governance.',
                'biography' => '<p>Prof. Marcus Okafor leads Atlas Learning Academy’s Data Science and Artificial Intelligence programmes. He has published extensively on interpretable machine learning and model risk management.</p>',
                'qualifications' => [
                    ['col1' => 'PhD in Statistical Machine Learning', 'col2' => 'University of Oxford'],
                    ['col1' => 'BSc (Hons) Mathematics', 'col2' => 'University of Manchester'],
                ],
                'areasOfExpertise' => [
                    ['col1' => 'Applied Machine Learning'],
                    ['col1' => 'Responsible AI Governance'],
                    ['col1' => 'Causal Inference'],
                ],
                'experienceSummary' => '<p>Former Lead Quantitative Researcher and academic advisor to international data science teams in healthcare, logistics, and fintech.</p>',
                'linkedinUrl' => 'https://www.linkedin.com',
            ],
            'dr-priya-nair' => [
                'title' => 'Dr. Priya Nair',
                'professionalTitle' => 'Director of Cloud Infrastructure & Cybersecurity',
                'img' => 'instructor-priya.svg',
                'shortDescription' => 'Guides cloud-native engineering, zero-trust security, and resilient operations.',
                'biography' => '<p>Dr. Priya Nair brings deep operational expertise in multi-region cloud platforms, Kubernetes security, and enterprise incident response.</p>',
                'qualifications' => [
                    ['col1' => 'PhD in Information Security', 'col2' => 'University College London'],
                    ['col1' => 'MEng Computer Engineering', 'col2' => 'National University of Singapore'],
                ],
                'areasOfExpertise' => [
                    ['col1' => 'Zero-Trust Cloud Security'],
                    ['col1' => 'Cloud-Native Infrastructure'],
                    ['col1' => 'Threat Modelling'],
                ],
                'experienceSummary' => '<p>14 years leading cloud security transformations and designing resilient infrastructure for regulated global enterprises.</p>',
                'linkedinUrl' => 'https://www.linkedin.com',
            ],
            'henrik-lindqvist' => [
                'title' => 'Henrik Lindqvist',
                'professionalTitle' => 'Senior Fellow in Business Analytics & Strategy',
                'img' => 'instructor-henrik.svg',
                'shortDescription' => 'Advises executives on analytical decision-making, digital strategy, and organisational design.',
                'biography' => '<p>Henrik Lindqvist teaches Business Analytics and Strategic Management at Atlas Learning Academy, bridging quantitative insight with executive decision-making.</p>',
                'qualifications' => [
                    ['col1' => 'MBA, Strategy & Operations', 'col2' => 'INSEAD'],
                    ['col1' => 'MSc Industrial Economics', 'col2' => 'KTH Royal Institute of Technology'],
                ],
                'areasOfExpertise' => [
                    ['col1' => 'Decision Intelligence'],
                    ['col1' => 'Executive Strategy'],
                    ['col1' => 'International Operations'],
                ],
                'experienceSummary' => '<p>Two decades advising Fortune 500 leadership teams on operating model transformation and data-informed strategy.</p>',
                'linkedinUrl' => 'https://www.linkedin.com',
            ],
        ];

        foreach ($instructorDefs as $slug => $def) {
            $this->instructors[$slug] = $this->upsertEntry('instructors', 'instructor', $slug, $def['title'], [
                'professionalTitle' => $def['professionalTitle'],
                'featuredImage' => $this->assetId($def['img']),
                'shortDescription' => $def['shortDescription'],
                'biography' => $def['biography'],
                'qualifications' => $def['qualifications'],
                'areasOfExpertise' => $def['areasOfExpertise'],
                'experienceSummary' => $def['experienceSummary'],
                'linkedinUrl' => $def['linkedinUrl'],
                'seoTitle' => $def['title'] . ' | Faculty | Atlas Learning Academy',
                'seoDescription' => $def['shortDescription'],
            ], $siteId);
        }

        // 4. Seed Courses (8 courses across all 7 categories for rich filtering & pagination)
        $courseDefs = [
            'enterprise-software-architecture' => [
                'title' => 'Enterprise Software Architecture & Distributed Systems',
                'cat' => 'software-engineering',
                'instructor' => 'dr-elena-vance',
                'img' => 'course-software-engineering.svg',
                'level' => 'Advanced',
                'duration' => '12 Weeks · Part-time',
                'mode' => 'Live Online',
                'cohort' => '2027-02-15',
                'featured' => true,
                'short' => 'Design resilient, observable, and scalable distributed software systems for modern international organisations.',
                'body' => '<p>This intensive programme equips senior engineers and technical leads with the architectural frameworks required to design, evolve, and govern distributed systems at scale.</p><p>Through weekly architecture reviews and real-world case studies, participants examine service boundaries, event-driven integration, consistency trade-offs, and reliability engineering.</p>',
                'prereq' => '<p>Minimum 3 years of professional software engineering experience and familiarity with backend services and relational databases.</p>',
                'outcomes' => [
                    ['col1' => 'Model bounded contexts and resilient service boundaries for complex domains'],
                    ['col1' => 'Evaluate consistency, latency, and fault-tolerance trade-offs across distributed stores'],
                    ['col1' => 'Author clear Architecture Decision Records (ADRs) for executive and engineering stakeholders'],
                ],
                'modules' => [
                    ['Module 1', 'Weeks 1–3', 'Domain boundaries, modular monoliths, and evolutionary architecture'],
                    ['Module 2', 'Weeks 4–6', 'Asynchronous messaging, idempotency, and event-driven patterns'],
                    ['Module 3', 'Weeks 7–9', 'Observability, SLOs, and failure-mode engineering'],
                    ['Module 4', 'Weeks 10–12', 'Capstone architecture review and technical governance'],
                ],
            ],
            'applied-data-science-foundations' => [
                'title' => 'Applied Data Science & Statistical Modelling',
                'cat' => 'data-science',
                'instructor' => 'prof-marcus-okafor',
                'img' => 'course-data-science.svg',
                'level' => 'Intermediate',
                'duration' => '10 Weeks · Part-time',
                'mode' => 'Hybrid',
                'cohort' => '2027-03-01',
                'featured' => true,
                'short' => 'Master exploratory analysis, statistical inference, and reproducible machine learning workflows using Python.',
                'body' => '<p>Designed for analysts and engineers transitioning into applied data science, this course builds rigorous statistical foundations alongside practical modelling skills.</p>',
                'prereq' => '<p>Working knowledge of Python or R and foundational undergraduate mathematics or statistics.</p>',
                'outcomes' => [
                    ['col1' => 'Formulate testable hypotheses and design clean analytical experiments'],
                    ['col1' => 'Build, validate, and interpret supervised and unsupervised learning models'],
                    ['col1' => 'Communicate uncertainty and model limitations clearly to non-technical leaders'],
                ],
                'modules' => [
                    ['Module 1', 'Weeks 1–3', 'Statistical inference, sampling, and experimental design'],
                    ['Module 2', 'Weeks 4–7', 'Regression, classification, and feature engineering pipelines'],
                    ['Module 3', 'Weeks 8–10', 'Model evaluation, drift monitoring, and applied capstone'],
                ],
            ],
            'applied-artificial-intelligence-systems' => [
                'title' => 'Applied Artificial Intelligence & Agentic Systems',
                'cat' => 'artificial-intelligence',
                'instructor' => 'prof-marcus-okafor',
                'img' => 'course-ai.svg',
                'level' => 'Advanced',
                'duration' => '8 Weeks · Intensive',
                'mode' => 'Live Online',
                'cohort' => '2027-02-22',
                'featured' => true,
                'short' => 'Architect retrieval-augmented, tool-using, and governed AI applications ready for enterprise environments.',
                'body' => '<p>Explore how foundation models, structured evaluation, and human-in-the-loop guardrails combine to deliver dependable AI capabilities in production.</p>',
                'prereq' => '<p>Experience building software applications in Python or TypeScript and familiarity with REST APIs.</p>',
                'outcomes' => [
                    ['col1' => 'Design retrieval-augmented generation (RAG) pipelines with measurable accuracy'],
                    ['col1' => 'Implement structured evaluation suites to benchmark latency, cost, and safety'],
                    ['col1' => 'Apply governance and privacy controls aligned with international standards'],
                ],
                'modules' => [
                    ['Module 1', 'Weeks 1–2', 'Foundation model capabilities, prompting, and structured outputs'],
                    ['Module 2', 'Weeks 3–5', 'Retrieval architectures, tool orchestration, and evaluation'],
                    ['Module 3', 'Weeks 6–8', 'Safety, observability, and enterprise deployment patterns'],
                ],
            ],
            'cloud-infrastructure-engineering' => [
                'title' => 'Cloud Infrastructure & Platform Engineering',
                'cat' => 'cloud-computing',
                'instructor' => 'dr-priya-nair',
                'img' => 'course-cloud.svg',
                'level' => 'Intermediate',
                'duration' => '10 Weeks · Part-time',
                'mode' => 'Live Online',
                'cohort' => '2027-03-10',
                'featured' => true,
                'short' => 'Build automated, multi-region cloud platforms with Infrastructure as Code, containers, and modern CI/CD.',
                'body' => '<p>Learn how platform teams design internal developer platforms, automate infrastructure provisioning, and balance cost, reliability, and developer velocity.</p>',
                'prereq' => '<p>Basic Linux command-line proficiency and exposure to version control with Git.</p>',
                'outcomes' => [
                    ['col1' => 'Provision reproducible cloud environments using Infrastructure as Code'],
                    ['col1' => 'Design containerised workloads with automated zero-downtime deployments'],
                    ['col1' => 'Implement cloud cost governance and multi-region resilience strategies'],
                ],
                'modules' => [
                    ['Module 1', 'Weeks 1–3', 'Cloud networking, identity, and Infrastructure as Code'],
                    ['Module 2', 'Weeks 4–7', 'Containers, orchestration, and automated delivery pipelines'],
                    ['Module 3', 'Weeks 8–10', 'Reliability engineering, FinOps, and platform operations'],
                ],
            ],
            'executive-business-analytics' => [
                'title' => 'Business Analytics & Decision Intelligence',
                'cat' => 'business-analytics',
                'instructor' => 'henrik-lindqvist',
                'img' => 'course-business-analytics.svg',
                'level' => 'Foundation',
                'duration' => '8 Weeks · Part-time',
                'mode' => 'Hybrid',
                'cohort' => '2027-03-15',
                'featured' => false,
                'short' => 'Transform operational data into clear executive metrics, forecasts, and strategic decisions.',
                'body' => '<p>A practical programme for managers, analysts, and consultants seeking to connect quantitative analysis directly to commercial and operational outcomes.</p>',
                'prereq' => '<p>Comfort with spreadsheets and business reporting; no prior programming required.</p>',
                'outcomes' => [
                    ['col1' => 'Define KPI hierarchies aligned with organisational strategy'],
                    ['col1' => 'Build executive dashboards and scenario-based financial forecasts'],
                    ['col1' => 'Present data-backed recommendations with clarity and rigour'],
                ],
                'modules' => [
                    ['Module 1', 'Weeks 1–3', 'Decision framing, KPIs, and data literacy'],
                    ['Module 2', 'Weeks 4–6', 'Forecasting, cohort analysis, and visual storytelling'],
                    ['Module 3', 'Weeks 7–8', 'Executive case study and boardroom presentation'],
                ],
            ],
            'enterprise-cybersecurity-governance' => [
                'title' => 'Cybersecurity Architecture & Zero-Trust Operations',
                'cat' => 'cybersecurity',
                'instructor' => 'dr-priya-nair',
                'img' => 'course-cybersecurity.svg',
                'level' => 'Advanced',
                'duration' => '10 Weeks · Part-time',
                'mode' => 'Live Online',
                'cohort' => '2027-04-05',
                'featured' => false,
                'short' => 'Protect modern digital institutions through threat modelling, identity-first security, and incident readiness.',
                'body' => '<p>Gain a structured command of defensive architecture, application security, and executive risk communication across hybrid cloud environments.</p>',
                'prereq' => '<p>Experience in systems administration, networking, or software development.</p>',
                'outcomes' => [
                    ['col1' => 'Conduct structured threat modelling across web and cloud architectures'],
                    ['col1' => 'Design zero-trust identity, access, and secrets management controls'],
                    ['col1' => 'Lead incident response tabletop exercises and post-incident reviews'],
                ],
                'modules' => [
                    ['Module 1', 'Weeks 1–3', 'Threat modelling and zero-trust identity foundations'],
                    ['Module 2', 'Weeks 4–7', 'Application, API, and cloud workload hardening'],
                    ['Module 3', 'Weeks 8–10', 'Detection engineering and incident response'],
                ],
            ],
            'strategic-technology-management' => [
                'title' => 'Strategic Technology & International Management',
                'cat' => 'business-and-management',
                'instructor' => 'henrik-lindqvist',
                'img' => 'course-management.svg',
                'level' => 'Executive',
                'duration' => '6 Weeks · Executive',
                'mode' => 'On-Campus',
                'cohort' => '2027-04-19',
                'featured' => false,
                'short' => 'Lead cross-border teams, digital transformation initiatives, and sustainable institutional growth.',
                'body' => '<p>Tailored for directors, department heads, and emerging executives navigating complex technological and organisational change.</p>',
                'prereq' => '<p>5+ years of management or team leadership experience.</p>',
                'outcomes' => [
                    ['col1' => 'Align technology roadmaps with long-term institutional objectives'],
                    ['col1' => 'Design high-trust, distributed international operating models'],
                    ['col1' => 'Evaluate capital allocation, vendor risk, and transformation KPIs'],
                ],
                'modules' => [
                    ['Module 1', 'Weeks 1–2', 'Strategic alignment and operating model design'],
                    ['Module 2', 'Weeks 3–4', 'Leading distributed international teams'],
                    ['Module 3', 'Weeks 5–6', 'Governance, risk, and executive simulation'],
                ],
            ],
            'fullstack-web-engineering' => [
                'title' => 'Modern Web Engineering & Accessibility Standards',
                'cat' => 'software-engineering',
                'instructor' => 'dr-elena-vance',
                'img' => 'course-software-engineering.svg',
                'level' => 'Foundation',
                'duration' => '8 Weeks · Part-time',
                'mode' => 'Live Online',
                'cohort' => '2027-04-12',
                'featured' => false,
                'short' => 'Build fast, semantic, WCAG 2.2 AA accessible web applications with modern frontend and backend architecture.',
                'body' => '<p>A hands-on engineering course covering semantic HTML5, modern CSS Grid/Flexbox, progressive JavaScript, and server-rendered web architectures.</p>',
                'prereq' => '<p>Basic familiarity with HTML, CSS, and programming fundamentals.</p>',
                'outcomes' => [
                    ['col1' => 'Build semantic, responsive interfaces that meet WCAG 2.2 AA standards'],
                    ['col1' => 'Optimise Core Web Vitals, caching, and asset delivery'],
                    ['col1' => 'Implement secure server-side validation and CSRF protection'],
                ],
                'modules' => [
                    ['Module 1', 'Weeks 1–3', 'Semantic HTML5, CSS Grid, and accessible UI patterns'],
                    ['Module 2', 'Weeks 4–6', 'Server-rendered templates, forms, and state management'],
                    ['Module 3', 'Weeks 7–8', 'Performance auditing and production deployment'],
                ],
            ],
        ];

        foreach ($courseDefs as $slug => $def) {
            $modulesPayload = [];
            foreach ($def['modules'] as $i => [$mTitle, $mSub, $mDesc]) {
                $modulesPayload['new' . ($i + 1)] = [
                    'type' => 'curriculumModule',
                    'fields' => [
                        'itemTitle' => $mTitle,
                        'itemSubtitle' => $mSub,
                        'itemDescription' => $mDesc,
                    ],
                ];
            }

            $this->courses[$slug] = $this->upsertEntry('courses', 'course', $slug, $def['title'], [
                'courseCategories' => [$this->courseCats[$def['cat']]],
                'courseInstructors' => [$this->instructors[$def['instructor']]],
                'featuredImage' => $this->assetId($def['img']),
                'shortDescription' => $def['short'],
                'bodyContent' => $def['body'],
                'courseLevel' => $def['level'],
                'courseDuration' => $def['duration'],
                'deliveryMode' => $def['mode'],
                'nextCohortDate' => $def['cohort'],
                'isFeatured' => $def['featured'],
                'learningOutcomes' => $def['outcomes'],
                'prerequisites' => $def['prereq'],
                'curriculumModules' => ['entries' => $modulesPayload],
                'ctaHeading' => 'Interested in this programme?',
                'ctaButtonLabel' => 'Enquire About This Programme',
                'seoTitle' => $def['title'] . ' | Atlas Learning Academy',
                'seoDescription' => $def['short'],
            ], $siteId);
        }

        // 5. Seed Learning Resources (6 items across all 4 categories)
        $resourceDefs = [
            'designing-resilient-service-boundaries' => [
                'title' => 'Designing Resilient Service Boundaries in Enterprise Systems',
                'cat' => 'articles',
                'author' => 'dr-elena-vance',
                'img' => 'resource-architecture.svg',
                'time' => '8 min read',
                'prog' => 'enterprise-software-architecture',
                'short' => 'A practical framework for deciding when to keep modules cohesive and when to extract independent services.',
                'body' => '<p>Many engineering organisations prematurely split applications into fine-grained services before understanding their domain boundaries. The result is distributed coupling without the promised autonomy.</p><h3>Three Signals for Service Extraction</h3><ul><li>Independent scaling or compliance requirements</li><li>Distinct team ownership with minimal cross-team coordination</li><li>Clear, versioned asynchronous contracts</li></ul><p>Start with a well-structured modular core and extract boundaries only when operational evidence justifies the network hop.</p>',
            ],
            'evaluating-ai-systems-with-rigour' => [
                'title' => 'Evaluating Applied AI Systems with Quantitative Rigour',
                'cat' => 'guides',
                'author' => 'prof-marcus-okafor',
                'img' => 'resource-ai-ethics.svg',
                'time' => '11 min read',
                'prog' => 'applied-artificial-intelligence-systems',
                'short' => 'How to build golden evaluation datasets, measure hallucination rates, and govern model updates.',
                'body' => '<p>Deploying foundation models without automated evaluation suites exposes organisations to silent regressions. A structured evaluation harness treats prompts, retrieval chunks, and model versions as testable software artefacts.</p><p>Combine deterministic schema checks, groundedness scoring, and periodic human expert review before promoting changes to production.</p>',
            ],
            'zero-trust-cloud-checklist' => [
                'title' => 'Zero-Trust Cloud Architecture: Implementation Tutorial',
                'cat' => 'tutorials',
                'author' => 'dr-priya-nair',
                'img' => 'resource-cloud-security.svg',
                'time' => '14 min read',
                'prog' => 'enterprise-cybersecurity-governance',
                'short' => 'Step-by-step guide to enforcing short-lived credentials, least-privilege IAM, and network segmentation.',
                'body' => '<p>Zero-trust architecture replaces implicit network trust with continuous verification of identity, device posture, and request context.</p><ol><li>Eliminate static long-lived API keys in favour of OIDC federation.</li><li>Scope service-to-service permissions to the minimum required actions.</li><li>Log every privileged control-plane action to immutable audit storage.</li></ol>',
            ],
            'executive-kpi-handbook' => [
                'title' => 'Executive KPI Design & Decision Intelligence Handbook',
                'cat' => 'learning-materials',
                'author' => 'henrik-lindqvist',
                'img' => 'course-business-analytics.svg',
                'time' => 'Downloadable Syllabus',
                'prog' => 'executive-business-analytics',
                'short' => 'Reference framework and worksheet for aligning departmental metrics with institutional strategy.',
                'body' => '<p>Effective metrics clarify accountability and illuminate trade-offs. This reference handbook outlines how to distinguish leading operational indicators from lagging financial outcomes.</p>',
            ],
            'reproducible-data-pipelines-guide' => [
                'title' => 'Reproducible Data Science Pipelines for Regulated Teams',
                'cat' => 'guides',
                'author' => 'prof-marcus-okafor',
                'img' => 'course-data-science.svg',
                'time' => '9 min read',
                'prog' => 'applied-data-science-foundations',
                'short' => 'Establish deterministic data versioning, feature lineage, and peer-reviewed notebooks.',
                'body' => '<p>Reproducibility is the cornerstone of trustworthy analytics. By pinning environment dependencies, versioning training snapshots, and separating exploration from production pipelines, teams accelerate auditability.</p>',
            ],
            'wcag-22-accessibility-checklist' => [
                'title' => 'WCAG 2.2 AA Engineering Checklist for Modern Web Teams',
                'cat' => 'tutorials',
                'author' => 'dr-elena-vance',
                'img' => 'course-software-engineering.svg',
                'time' => '10 min read',
                'prog' => 'fullstack-web-engineering',
                'short' => 'Practical verification steps for keyboard navigation, focus visibility, contrast, and semantic landmarks.',
                'body' => '<p>Accessibility is most effective when built into component architecture from day one rather than retrofitted prior to launch.</p><p>Verify skip links, landmark regions, 4.5:1 text contrast, visible focus rings, and reduced-motion media queries on every release.</p>',
            ],
        ];

        foreach ($resourceDefs as $slug => $def) {
            $this->upsertEntry('resources', 'resource', $slug, $def['title'], [
                'resourceCategories' => [$this->resourceCats[$def['cat']]],
                'resourceAuthor' => [$this->instructors[$def['author']]],
                'readingTime' => $def['time'],
                'featuredImage' => $this->assetId($def['img']),
                'shortDescription' => $def['short'],
                'bodyContent' => $def['body'],
                'relatedProgrammes' => [$this->courses[$def['prog']]],
                'seoTitle' => $def['title'] . ' | Learning Resources | Atlas Learning Academy',
                'seoDescription' => $def['short'],
            ], $siteId);
        }

        // 6. Seed Announcements & Events
        $announcementDefs = [
            'spring-2027-admissions-open' => [
                'title' => 'Spring 2027 Cohort Admissions Now Open',
                'cat' => 'application-deadlines',
                'deadline' => '2027-01-31',
                'prog' => 'enterprise-software-architecture',
                'short' => 'Applications are now open for our February and March 2027 international cohorts across all seven schools.',
                'body' => '<p>Atlas Learning Academy is pleased to welcome applications for the Spring 2027 academic term. Early enquiries receive priority advisor consultations and cohort placement.</p>',
            ],
            'applied-ai-curriculum-expansion' => [
                'title' => 'New Applied AI & Agentic Systems Programme Launched',
                'cat' => 'upcoming-programmes',
                'deadline' => '2027-02-10',
                'prog' => 'applied-artificial-intelligence-systems',
                'short' => 'Introducing an 8-week intensive programme focused on production AI architecture, evaluation, and governance.',
                'body' => '<p>Led by Prof. Marcus Okafor, this new programme addresses the growing demand for engineers who can design, evaluate, and govern modern AI systems responsibly.</p>',
            ],
            'international-faculty-symposium' => [
                'title' => 'Annual International Faculty & Industry Symposium',
                'cat' => 'institutional-updates',
                'deadline' => null,
                'prog' => 'strategic-technology-management',
                'short' => 'Faculty and visiting fellows convene to review curriculum standards and applied research priorities for 2027.',
                'body' => '<p>Our annual academic review brings together practitioners from London, Zurich, Singapore, and Toronto to ensure Atlas curricula reflect contemporary industry practice.</p>',
            ],
            'digital-accessibility-initiative' => [
                'title' => 'Atlas Commits to WCAG 2.2 AA Across All Learning Portals',
                'cat' => 'academy-announcements',
                'deadline' => null,
                'prog' => 'fullstack-web-engineering',
                'short' => 'Our institution reinforces its commitment to accessible international education and inclusive digital standards.',
                'body' => '<p>Accessibility is central to our mission. All public resources, course catalogues, and admissions workflows are audited against WCAG 2.2 AA criteria.</p>',
            ],
        ];

        foreach ($announcementDefs as $slug => $def) {
            $this->upsertEntry('announcements', 'announcement', $slug, $def['title'], [
                'announcementCategories' => [$this->announcementCats[$def['cat']]],
                'deadlineDate' => $def['deadline'],
                'featuredImage' => $this->assetId('announcement-cohort.svg'),
                'shortDescription' => $def['short'],
                'bodyContent' => $def['body'],
                'relatedProgrammes' => [$this->courses[$def['prog']]],
                'seoTitle' => $def['title'] . ' | News | Atlas Learning Academy',
                'seoDescription' => $def['short'],
            ], $siteId);
        }

        $eventDefs = [
            'admissions-information-session-january' => [
                'title' => 'Virtual Admissions Information Session & Curriculum Q&A',
                'start' => '2027-01-14 16:00:00',
                'end' => '2027-01-14 17:15:00',
                'location' => 'Live Online (Global Broadcast)',
                'regUrl' => '/admissions#enquiry-form',
                'prog' => 'enterprise-software-architecture',
                'short' => 'Meet our academic advisors and programme directors to discuss cohort schedules, prerequisites, and learning outcomes.',
                'body' => '<p>Join our admissions team and faculty representatives for a live 75-minute briefing covering Spring 2027 programmes, weekly time commitments, and application steps.</p>',
            ],
            'applied-ai-open-lecture' => [
                'title' => 'Open Lecture: Designing Governed AI Workflows',
                'start' => '2027-01-22 15:00:00',
                'end' => '2027-01-22 16:30:00',
                'location' => 'London Campus & Live Stream',
                'regUrl' => '/admissions#enquiry-form',
                'prog' => 'applied-artificial-intelligence-systems',
                'short' => 'Prof. Marcus Okafor presents practical evaluation and safety patterns for enterprise AI teams.',
                'body' => '<p>An open academic lecture exploring how engineering and data teams establish measurable quality benchmarks for generative and agentic systems.</p>',
            ],
        ];

        foreach ($eventDefs as $slug => $def) {
            $this->upsertEntry('events', 'event', $slug, $def['title'], [
                'eventStartDate' => $def['start'],
                'eventEndDate' => $def['end'],
                'eventLocation' => $def['location'],
                'eventRegistrationUrl' => $def['regUrl'],
                'featuredImage' => $this->assetId('hero-campus.svg'),
                'shortDescription' => $def['short'],
                'bodyContent' => $def['body'],
                'relatedProgrammes' => [$this->courses[$def['prog']]],
                'seoTitle' => $def['title'] . ' | Events | Atlas Learning Academy',
                'seoDescription' => $def['short'],
            ], $siteId);
        }

        // 7. Seed Single Pages
        $this->updateSingle('home', [
            'heroEyebrow' => 'International Executive & Technical Education',
            'heroHeading' => 'Advancing technical mastery and strategic leadership for a connected world.',
            'heroSubheading' => 'Atlas Learning Academy delivers rigorous, practitioner-led programmes across software engineering, data science, artificial intelligence, cloud infrastructure, cybersecurity, and management.',
            'heroImage' => $this->assetId('hero-campus.svg'),
            'heroPrimaryCtaLabel' => 'Explore Programmes',
            'heroPrimaryCtaUrl' => '/courses',
            'heroSecondaryCtaLabel' => 'Speak with Admissions',
            'heroSecondaryCtaUrl' => '/admissions',
            'shortDescription' => 'An international training institution uniting academic rigour with contemporary industry practice.',
            'bodyContent' => '<p>Founded to bridge the gap between theoretical depth and real-world execution, Atlas Learning Academy brings together senior architects, researchers, and executive educators to mentor ambitious professionals worldwide.</p>',
            'whyAtlasPoints' => [
                'entries' => [
                    ['type' => 'featurePoint', 'fields' => ['itemTitle' => 'Practitioner-Led Faculty', 'itemSubtitle' => '01', 'itemDescription' => 'Learn directly from principal architects, researchers, and executives actively shaping global technology organisations.']],
                    ['type' => 'featurePoint', 'fields' => ['itemTitle' => 'Applied Studio Curricula', 'itemSubtitle' => '02', 'itemDescription' => 'Every programme centres on real architectural reviews, case studies, and structured peer feedback.']],
                    ['type' => 'featurePoint', 'fields' => ['itemTitle' => 'International Cohorts', 'itemSubtitle' => '03', 'itemDescription' => 'Collaborate with peers across Europe, North America, Africa, and Asia-Pacific in live, time-zone-friendly sessions.']],
                    ['type' => 'featurePoint', 'fields' => ['itemTitle' => 'Flexible Executive Pacing', 'itemSubtitle' => '04', 'itemDescription' => 'Part-time and hybrid schedules designed for working professionals balancing leadership and study.']],
                ],
            ],
            'testimonials' => [
                'entries' => [
                    ['type' => 'testimonialItem', 'fields' => ['itemDescription' => '“The architecture reviews challenged how our entire engineering group thinks about service boundaries and operational resilience.”', 'itemTitle' => 'Demo Learner — Sofia Lindholm', 'itemSubtitle' => 'Demonstration Profile · Software Architecture Cohort']],
                    ['type' => 'testimonialItem', 'fields' => ['itemDescription' => '“Moving from exploratory notebooks to governed, reproducible AI pipelines gave our analytics team immediate confidence.”', 'itemTitle' => 'Demo Learner — David Mensah', 'itemSubtitle' => 'Demonstration Profile · Applied AI Cohort']],
                    ['type' => 'testimonialItem', 'fields' => ['itemDescription' => '“Clear frameworks, thoughtful faculty feedback, and an international cohort that broadened my strategic perspective.”', 'itemTitle' => 'Demo Learner — Claire Beaumont', 'itemSubtitle' => 'Demonstration Profile · Business Analytics Cohort']],
                ],
            ],
            'ctaHeading' => 'Ready to plan your next academic step?',
            'ctaBody' => 'Connect with our admissions advisors to discuss programme fit, cohort schedules, or team sponsorship.',
            'ctaButtonLabel' => 'Request Programme Information',
            'ctaButtonUrl' => '/admissions',
            'seoTitle' => 'Atlas Learning Academy | International Technology & Management Education',
            'seoDescription' => 'Explore practitioner-led programmes in Software Engineering, Data Science, AI, Cloud Computing, Cybersecurity, and Business Management at Atlas Learning Academy.',
        ], $siteId);

        $this->updateSingle('about', [
            'heroEyebrow' => 'About Atlas Learning Academy',
            'heroHeading' => 'Rigorous education built for modern technical and executive leaders.',
            'heroSubheading' => 'We combine academic discipline, practitioner mentorship, and an international learning community.',
            'featuredImage' => $this->assetId('hero-campus.svg'),
            'bodyContent' => '<p>Atlas Learning Academy is an independent international training institution dedicated to high-impact continuing education in computing, data, security, and strategic management.</p><p>Our programmes are designed for professionals who value clarity of thought, ethical responsibility, and measurable capability.</p>',
            'missionStatement' => '<p>To empower working professionals and organisations worldwide with rigorous, accessible, and immediately applicable education across technology and leadership.</p>',
            'visionStatement' => '<p>A global community of thoughtful builders and leaders who design resilient systems, govern emerging technologies responsibly, and elevate institutional standards.</p>',
            'educationalPhilosophy' => '<p>We believe deep understanding comes from active synthesis: pairing foundational principles with structured critique, real-world case analysis, and direct dialogue with experienced faculty.</p>',
            'leadershipTeam' => array_values($this->instructors),
            'valuesList' => [
                'entries' => [
                    ['type' => 'valueItem', 'fields' => ['itemTitle' => 'Academic Rigour', 'itemDescription' => 'Curricula grounded in enduring principles rather than fleeting trends.']],
                    ['type' => 'valueItem', 'fields' => ['itemTitle' => 'Practical Relevance', 'itemDescription' => 'Every module translates directly into architectural, analytical, or leadership capability.']],
                    ['type' => 'valueItem', 'fields' => ['itemTitle' => 'Inclusive Access', 'itemDescription' => 'Designed to WCAG 2.2 AA standards with flexible international scheduling.']],
                    ['type' => 'valueItem', 'fields' => ['itemTitle' => 'Ethical Stewardship', 'itemDescription' => 'Embedding security, privacy, and responsible AI governance across all disciplines.']],
                ],
            ],
            'historyOverview' => '<p>Established by a coalition of university lecturers and principal industry architects, Atlas Learning Academy has grown into an international hub for specialist executive and technical education.</p>',
            'historyMilestones' => [
                'entries' => [
                    ['type' => 'milestoneItem', 'fields' => ['itemSubtitle' => '2021', 'itemTitle' => 'Founding Cohort in London', 'itemDescription' => 'Launched our inaugural Software Architecture and Data Science seminars with 45 participants.']],
                    ['type' => 'milestoneItem', 'fields' => ['itemSubtitle' => '2023', 'itemTitle' => 'International Hybrid Campus', 'itemDescription' => 'Expanded live-online and hybrid delivery to serve learners across 28 countries.']],
                    ['type' => 'milestoneItem', 'fields' => ['itemSubtitle' => '2025', 'itemTitle' => 'School of AI & Cloud Security', 'itemDescription' => 'Introduced dedicated tracks in Applied AI Governance and Zero-Trust Cloud Engineering.']],
                    ['type' => 'milestoneItem', 'fields' => ['itemSubtitle' => '2026', 'itemTitle' => 'Open Knowledge Hub', 'itemDescription' => 'Published open-access technical guides and architectural checklists for the global community.']],
                ],
            ],
            'seoTitle' => 'About Us | Atlas Learning Academy',
            'seoDescription' => 'Learn about Atlas Learning Academy’s mission, vision, educational philosophy, leadership faculty, and institutional values.',
        ], $siteId);

        $this->updateSingle('admissions', [
            'heroEyebrow' => 'Admissions & Enquiries',
            'heroHeading' => 'A transparent, supportive path to joining your next cohort.',
            'heroSubheading' => 'Whether you are applying as an individual professional or sponsoring a team, our admissions advisors guide you through programme selection and cohort readiness.',
            'bodyContent' => '<p>Atlas Learning Academy operates rolling admissions for upcoming seasonal cohorts. We review each enquiry individually to ensure participants join a programme matched to their experience and goals.</p>',
            'applicationSteps' => [
                'entries' => [
                    ['type' => 'stepItem', 'fields' => ['itemSubtitle' => 'Step 01', 'itemTitle' => 'Explore Programmes', 'itemDescription' => 'Review curriculum overviews, prerequisites, and cohort dates in our course catalogue.']],
                    ['type' => 'stepItem', 'fields' => ['itemSubtitle' => 'Step 02', 'itemTitle' => 'Submit an Enquiry', 'itemDescription' => 'Complete the programme enquiry form below to connect with an admissions advisor.']],
                    ['type' => 'stepItem', 'fields' => ['itemSubtitle' => 'Step 03', 'itemTitle' => 'Advisor Consultation', 'itemDescription' => 'Discuss your background, learning objectives, and preferred cohort schedule.']],
                    ['type' => 'stepItem', 'fields' => ['itemSubtitle' => 'Step 04', 'itemTitle' => 'Cohort Confirmation', 'itemDescription' => 'Receive your onboarding syllabus, reading list, and welcome orientation details.']],
                ],
            ],
            'faqItems' => [
                'entries' => [
                    ['type' => 'faqItem', 'fields' => ['itemTitle' => 'How much weekly time should I plan for a part-time programme?', 'itemDescription' => 'Most part-time programmes require 5 to 7 hours per week, including live faculty sessions, guided readings, and applied studio work.']],
                    ['type' => 'faqItem', 'fields' => ['itemTitle' => 'Are live sessions recorded for international time zones?', 'itemDescription' => 'Yes. All live seminars are recorded and accompanied by structured written summaries and asynchronous faculty Q&A threads.']],
                    ['type' => 'faqItem', 'fields' => ['itemTitle' => 'Can organisations sponsor multiple team members?', 'itemDescription' => 'Yes. We work with engineering, data, and leadership teams to coordinate group enrolments and tailored cohort schedules.']],
                    ['type' => 'faqItem', 'fields' => ['itemTitle' => 'What if I am unsure which course level fits my background?', 'itemDescription' => 'Submit a programme enquiry and an admissions advisor will review your experience and recommend the most suitable track.']],
                ],
            ],
            'ctaHeading' => 'Have specific questions for our team?',
            'ctaBody' => 'Reach out directly via our contact page or submit your programme enquiry above.',
            'ctaButtonLabel' => 'Visit Contact Page',
            'ctaButtonUrl' => '/contact',
            'seoTitle' => 'Admissions | Atlas Learning Academy',
            'seoDescription' => 'Explore the Atlas Learning Academy admissions process, cohort FAQs, and submit a programme enquiry.',
        ], $siteId);

        $this->updateSingle('contact', [
            'heroEyebrow' => 'Contact Atlas Learning Academy',
            'heroHeading' => 'Get in touch with our admissions and academic teams.',
            'heroSubheading' => 'We welcome general enquiries, programme questions, and institutional partnership discussions.',
            'bodyContent' => '<p>Our admissions and student support offices respond to all enquiries within one business day.</p>',
            'seoTitle' => 'Contact Us | Atlas Learning Academy',
            'seoDescription' => 'Contact Atlas Learning Academy for general enquiries, programme guidance, and campus information.',
        ], $siteId);

        $this->updateSingle('privacyPolicy', [
            'shortDescription' => 'How Atlas Learning Academy handles personal data, enquiry submissions, and cookie preferences.',
            'bodyContent' => '<h2>Data &amp; Privacy Commitment</h2><p>Atlas Learning Academy processes enquiry submissions solely to respond to your request for programme or institutional information. We do not sell personal data to third parties.</p><h2>Cookie &amp; Analytics Preferences</h2><p>Analytics cookies (Google Analytics 4 and Google Tag Manager) are only activated when you explicitly grant consent via our cookie banner. Essential session and CSRF security cookies are strictly necessary for form protection.</p>',
            'seoTitle' => 'Privacy & Cookie Policy | Atlas Learning Academy',
            'seoDescription' => 'Read Atlas Learning Academy’s privacy notice and cookie consent policy.',
        ], $siteId);

        // 8. Seed Globals
        $this->updateGlobal('siteSettings', [
            'institutionName' => 'Atlas Learning Academy',
            'tagline' => 'International Executive & Technical Education',
            'seoDescription' => 'Atlas Learning Academy is an international education and training institution offering practitioner-led programmes in technology, data, and management.',
        ]);

        $this->updateGlobal('contactInformation', [
            'primaryEmail' => 'hello@atlasacademy.edu',
            'admissionsEmail' => 'admissions@atlasacademy.edu',
            'phone' => '+44 20 7946 0821',
            'campusAddress' => "42 Bloomsbury Square\nLondon WC1A 2RL",
            'cityCountry' => 'London, United Kingdom · Global Online',
            'officeHours' => 'Monday – Friday, 08:30 – 18:00 GMT',
        ]);

        $this->updateGlobal('socialMedia', [
            'linkedinUrl' => 'https://www.linkedin.com',
            'githubUrl' => 'https://github.com',
            'youtubeUrl' => 'https://www.youtube.com',
            'xUrl' => 'https://x.com',
        ]);

        $this->updateGlobal('navigation', [
            'headerLinks' => [
                'entries' => [
                    ['type' => 'navLink', 'fields' => ['itemTitle' => 'Courses', 'itemUrl' => '/courses', 'openInNewTab' => false]],
                    ['type' => 'navLink', 'fields' => ['itemTitle' => 'Instructors', 'itemUrl' => '/instructors', 'openInNewTab' => false]],
                    ['type' => 'navLink', 'fields' => ['itemTitle' => 'Resources', 'itemUrl' => '/resources', 'openInNewTab' => false]],
                    ['type' => 'navLink', 'fields' => ['itemTitle' => 'News & Events', 'itemUrl' => '/news', 'openInNewTab' => false]],
                    ['type' => 'navLink', 'fields' => ['itemTitle' => 'About', 'itemUrl' => '/about', 'openInNewTab' => false]],
                    ['type' => 'navLink', 'fields' => ['itemTitle' => 'Admissions', 'itemUrl' => '/admissions', 'openInNewTab' => false]],
                ],
            ],
        ]);

        $this->updateGlobal('footerSettings', [
            'footerSummary' => 'An independent international institution advancing technical mastery, analytical rigour, and executive leadership.',
            'copyrightText' => 'Atlas Learning Academy. All rights reserved.',
            'quickLinks' => [
                'entries' => [
                    ['type' => 'navLink', 'fields' => ['itemTitle' => 'About Us', 'itemUrl' => '/about', 'openInNewTab' => false]],
                    ['type' => 'navLink', 'fields' => ['itemTitle' => 'Instructors', 'itemUrl' => '/instructors', 'openInNewTab' => false]],
                    ['type' => 'navLink', 'fields' => ['itemTitle' => 'Learning Resources', 'itemUrl' => '/resources', 'openInNewTab' => false]],
                    ['type' => 'navLink', 'fields' => ['itemTitle' => 'News & Announcements', 'itemUrl' => '/news', 'openInNewTab' => false]],
                    ['type' => 'navLink', 'fields' => ['itemTitle' => 'Admissions', 'itemUrl' => '/admissions', 'openInNewTab' => false]],
                    ['type' => 'navLink', 'fields' => ['itemTitle' => 'Contact', 'itemUrl' => '/contact', 'openInNewTab' => false]],
                ],
            ],
            'programmeLinks' => [
                'entries' => [
                    ['type' => 'navLink', 'fields' => ['itemTitle' => 'Software Engineering', 'itemUrl' => '/courses?category=software-engineering', 'openInNewTab' => false]],
                    ['type' => 'navLink', 'fields' => ['itemTitle' => 'Data Science', 'itemUrl' => '/courses?category=data-science', 'openInNewTab' => false]],
                    ['type' => 'navLink', 'fields' => ['itemTitle' => 'Artificial Intelligence', 'itemUrl' => '/courses?category=artificial-intelligence', 'openInNewTab' => false]],
                    ['type' => 'navLink', 'fields' => ['itemTitle' => 'Cloud Computing', 'itemUrl' => '/courses?category=cloud-computing', 'openInNewTab' => false]],
                    ['type' => 'navLink', 'fields' => ['itemTitle' => 'Cybersecurity', 'itemUrl' => '/courses?category=cybersecurity', 'openInNewTab' => false]],
                    ['type' => 'navLink', 'fields' => ['itemTitle' => 'Business & Management', 'itemUrl' => '/courses?category=business-and-management', 'openInNewTab' => false]],
                ],
            ],
        ]);

        $this->updateGlobal('analyticsConfiguration', [
            'enableAnalytics' => true,
            'cookieBannerHeading' => 'Your Privacy & Cookie Preferences',
            'cookieBannerText' => 'We use essential cookies to keep forms secure and, with your consent, analytics cookies (GA4 / GTM) to understand how visitors engage with our programmes.',
        ]);

        return true;
    }

    public function safeDown(): bool
    {
        return true;
    }

    private function seedAssets(): void
    {
        $volume = Craft::$app->getVolumes()->getVolumeByHandle('media');
        if (!$volume) {
            return;
        }
        $folder = Craft::$app->getAssets()->getRootFolderByVolumeId($volume->id);
        $uploadDir = Craft::getAlias('@webroot/uploads');
        if (!is_dir($uploadDir)) {
            return;
        }

        foreach (glob($uploadDir . '/*.svg') as $filePath) {
            $filename = basename($filePath);
            $existing = Asset::find()->volumeId($volume->id)->filename($filename)->one();
            if ($existing) {
                $this->assets[$filename] = $existing->id;
                continue;
            }

            $asset = new Asset();
            $asset->tempFilePath = $filePath;
            $asset->filename = $filename;
            $asset->newFolderId = $folder->id;
            $asset->volumeId = $volume->id;
            $asset->avoidFilenameConflicts = false;
            $asset->setScenario(Asset::SCENARIO_CREATE);
            $asset->title = ucwords(str_replace(['-', '.svg'], [' ', ''], $filename));
            $asset->alt = $asset->title . ' — Atlas Learning Academy';

            // Copy to temp so Craft's asset indexer doesn't delete original on move
            $tmp = sys_get_temp_dir() . '/' . $filename;
            copy($filePath, $tmp);
            $asset->tempFilePath = $tmp;

            if (Craft::$app->getElements()->saveElement($asset)) {
                $this->assets[$filename] = $asset->id;
            }
        }
    }

    private function assetId(string $filename): array
    {
        return isset($this->assets[$filename]) ? [$this->assets[$filename]] : [];
    }

    private function upsertCategory(string $groupHandle, string $slug, string $title, array $fields, int $siteId): int
    {
        $group = Craft::$app->getCategories()->getGroupByHandle($groupHandle);
        $existing = Category::find()->group($groupHandle)->slug($slug)->siteId($siteId)->one();
        $cat = $existing ?: new Category();
        $cat->groupId = $group->id;
        $cat->siteId = $siteId;
        $cat->title = $title;
        $cat->slug = $slug;
        $cat->setFieldValues($fields);

        if (!Craft::$app->getElements()->saveElement($cat)) {
            throw new \RuntimeException("Failed to save category {$slug}: " . json_encode($cat->getErrors()));
        }

        return $cat->id;
    }

    private function upsertEntry(string $sectionHandle, string $typeHandle, string $slug, string $title, array $fields, int $siteId): int
    {
        $section = Craft::$app->getEntries()->getSectionByHandle($sectionHandle);
        $entryType = Craft::$app->getEntries()->getEntryTypeByHandle($typeHandle);
        $existing = Entry::find()->section($sectionHandle)->slug($slug)->siteId($siteId)->status(null)->one();

        $entry = $existing ?: new Entry();
        $entry->sectionId = $section->id;
        $entry->typeId = $entryType->id;
        $entry->siteId = $siteId;
        $entry->title = $title;
        $entry->slug = $slug;
        $entry->enabled = true;
        $entry->setFieldValues($fields);

        if (!Craft::$app->getElements()->saveElement($entry)) {
            throw new \RuntimeException("Failed to save entry {$slug}: " . json_encode($entry->getErrors()));
        }

        return $entry->id;
    }

    private function updateSingle(string $sectionHandle, array $fields, int $siteId): void
    {
        $entry = Entry::find()->section($sectionHandle)->siteId($siteId)->status(null)->one();
        if (!$entry) {
            return;
        }
        $entry->setFieldValues($fields);
        if (!Craft::$app->getElements()->saveElement($entry)) {
            throw new \RuntimeException("Failed to update single {$sectionHandle}: " . json_encode($entry->getErrors()));
        }
    }

    private function updateGlobal(string $handle, array $fields): void
    {
        $set = Craft::$app->getGlobals()->getSetByHandle($handle);
        if (!$set) {
            return;
        }
        $set->setFieldValues($fields);
        if (!Craft::$app->getGlobals()->saveSet($set)) {
            throw new \RuntimeException("Failed to update global {$handle}: " . json_encode($set->getErrors()));
        }
    }
}
