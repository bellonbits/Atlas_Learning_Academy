<?php

namespace craft\contentmigrations;

use Craft;
use craft\db\Migration;
use craft\elements\Entry;

/**
 * Populates Craft 5 Matrix fields with explicit sortOrder + entries keys
 * across courses, singles, navigation, and footerSettings.
 */
class m261220_000005_populate_matrix_sort_order extends Migration
{
    public function safeUp(): bool
    {
        $siteId = Craft::$app->getSites()->getPrimarySite()->id;

        // Helper to build Craft 5 Matrix payload
        $matrix = function (string $type, array $rows): array {
            $entries = [];
            $sortOrder = [];
            foreach (array_values($rows) as $i => $fields) {
                $key = 'new' . ($i + 1);
                $sortOrder[] = $key;
                $entries[$key] = [
                    'type' => $type,
                    'fields' => $fields,
                ];
            }
            return [
                'sortOrder' => $sortOrder,
                'entries' => $entries,
            ];
        };

        // 1. Navigation & Footer Globals
        $this->saveGlobal('navigation', [
            'headerLinks' => $matrix('navLink', [
                ['itemTitle' => 'Courses', 'itemUrl' => '/courses', 'openInNewTab' => false],
                ['itemTitle' => 'Instructors', 'itemUrl' => '/instructors', 'openInNewTab' => false],
                ['itemTitle' => 'Resources', 'itemUrl' => '/resources', 'openInNewTab' => false],
                ['itemTitle' => 'News & Events', 'itemUrl' => '/news', 'openInNewTab' => false],
                ['itemTitle' => 'About', 'itemUrl' => '/about', 'openInNewTab' => false],
                ['itemTitle' => 'Admissions', 'itemUrl' => '/admissions', 'openInNewTab' => false],
            ]),
        ]);

        $this->saveGlobal('footerSettings', [
            'quickLinks' => $matrix('navLink', [
                ['itemTitle' => 'About Us', 'itemUrl' => '/about', 'openInNewTab' => false],
                ['itemTitle' => 'Instructors', 'itemUrl' => '/instructors', 'openInNewTab' => false],
                ['itemTitle' => 'Learning Resources', 'itemUrl' => '/resources', 'openInNewTab' => false],
                ['itemTitle' => 'News & Announcements', 'itemUrl' => '/news', 'openInNewTab' => false],
                ['itemTitle' => 'Admissions', 'itemUrl' => '/admissions', 'openInNewTab' => false],
                ['itemTitle' => 'Contact', 'itemUrl' => '/contact', 'openInNewTab' => false],
            ]),
            'programmeLinks' => $matrix('navLink', [
                ['itemTitle' => 'Software Engineering', 'itemUrl' => '/courses?category=software-engineering', 'openInNewTab' => false],
                ['itemTitle' => 'Data Science', 'itemUrl' => '/courses?category=data-science', 'openInNewTab' => false],
                ['itemTitle' => 'Artificial Intelligence', 'itemUrl' => '/courses?category=artificial-intelligence', 'openInNewTab' => false],
                ['itemTitle' => 'Cloud Computing', 'itemUrl' => '/courses?category=cloud-computing', 'openInNewTab' => false],
                ['itemTitle' => 'Cybersecurity', 'itemUrl' => '/courses?category=cybersecurity', 'openInNewTab' => false],
                ['itemTitle' => 'Business & Management', 'itemUrl' => '/courses?category=business-and-management', 'openInNewTab' => false],
            ]),
        ]);

        // 2. Home Single
        $this->saveEntry('home', null, [
            'whyAtlasPoints' => $matrix('featurePoint', [
                ['itemTitle' => 'Practitioner-Led Faculty', 'itemSubtitle' => '01', 'itemDescription' => 'Learn directly from principal architects, researchers, and executives actively shaping global technology organisations.'],
                ['itemTitle' => 'Applied Studio Curricula', 'itemSubtitle' => '02', 'itemDescription' => 'Every programme centres on real architectural reviews, case studies, and structured peer feedback.'],
                ['itemTitle' => 'International Cohorts', 'itemSubtitle' => '03', 'itemDescription' => 'Collaborate with peers across Europe, North America, Africa, and Asia-Pacific in live, time-zone-friendly sessions.'],
                ['itemTitle' => 'Flexible Executive Pacing', 'itemSubtitle' => '04', 'itemDescription' => 'Part-time and hybrid schedules designed for working professionals balancing leadership and study.'],
            ]),
            'testimonials' => $matrix('testimonialItem', [
                ['itemDescription' => '“The architecture reviews challenged how our entire engineering group thinks about service boundaries and operational resilience.”', 'itemTitle' => 'Demo Learner — Sofia Lindholm', 'itemSubtitle' => 'Demonstration Profile · Software Architecture Cohort'],
                ['itemDescription' => '“Moving from exploratory notebooks to governed, reproducible AI pipelines gave our analytics team immediate confidence.”', 'itemTitle' => 'Demo Learner — David Mensah', 'itemSubtitle' => 'Demonstration Profile · Applied AI Cohort'],
                ['itemDescription' => '“Clear frameworks, thoughtful faculty feedback, and an international cohort that broadened my strategic perspective.”', 'itemTitle' => 'Demo Learner — Claire Beaumont', 'itemSubtitle' => 'Demonstration Profile · Business Analytics Cohort'],
            ]),
        ], $siteId);

        // 3. About Single
        $this->saveEntry('about', null, [
            'valuesList' => $matrix('valueItem', [
                ['itemTitle' => 'Academic Rigour', 'itemDescription' => 'Curricula grounded in enduring principles rather than fleeting trends.'],
                ['itemTitle' => 'Practical Relevance', 'itemDescription' => 'Every module translates directly into architectural, analytical, or leadership capability.'],
                ['itemTitle' => 'Inclusive Access', 'itemDescription' => 'Designed to WCAG 2.2 AA standards with flexible international scheduling.'],
                ['itemTitle' => 'Ethical Stewardship', 'itemDescription' => 'Embedding security, privacy, and responsible AI governance across all disciplines.'],
            ]),
            'historyMilestones' => $matrix('milestoneItem', [
                ['itemSubtitle' => '2021', 'itemTitle' => 'Founding Cohort in London', 'itemDescription' => 'Launched our inaugural Software Architecture and Data Science seminars with 45 participants.'],
                ['itemSubtitle' => '2023', 'itemTitle' => 'International Hybrid Campus', 'itemDescription' => 'Expanded live-online and hybrid delivery to serve learners across 28 countries.'],
                ['itemSubtitle' => '2025', 'itemTitle' => 'School of AI & Cloud Security', 'itemDescription' => 'Introduced dedicated tracks in Applied AI Governance and Zero-Trust Cloud Engineering.'],
                ['itemSubtitle' => '2026', 'itemTitle' => 'Open Knowledge Hub', 'itemDescription' => 'Published open-access technical guides and architectural checklists for the global community.'],
            ]),
        ], $siteId);

        // 4. Admissions Single
        $this->saveEntry('admissions', null, [
            'applicationSteps' => $matrix('stepItem', [
                ['itemSubtitle' => 'Step 01', 'itemTitle' => 'Explore Programmes', 'itemDescription' => 'Review curriculum overviews, prerequisites, and cohort dates in our course catalogue.'],
                ['itemSubtitle' => 'Step 02', 'itemTitle' => 'Submit an Enquiry', 'itemDescription' => 'Complete the programme enquiry form below to connect with an admissions advisor.'],
                ['itemSubtitle' => 'Step 03', 'itemTitle' => 'Advisor Consultation', 'itemDescription' => 'Discuss your background, learning objectives, and preferred cohort schedule.'],
                ['itemSubtitle' => 'Step 04', 'itemTitle' => 'Cohort Confirmation', 'itemDescription' => 'Receive your onboarding syllabus, reading list, and welcome orientation details.'],
            ]),
            'faqItems' => $matrix('faqItem', [
                ['itemTitle' => 'How much weekly time should I plan for a part-time programme?', 'itemDescription' => 'Most part-time programmes require 5 to 7 hours per week, including live faculty sessions, guided readings, and applied studio work.'],
                ['itemTitle' => 'Are live sessions recorded for international time zones?', 'itemDescription' => 'Yes. All live seminars are recorded and accompanied by structured written summaries and asynchronous faculty Q&A threads.'],
                ['itemTitle' => 'Can organisations sponsor multiple team members?', 'itemDescription' => 'Yes. We work with engineering, data, and leadership teams to coordinate group enrolments and tailored cohort schedules.'],
                ['itemTitle' => 'What if I am unsure which course level fits my background?', 'itemDescription' => 'Submit a programme enquiry and an admissions advisor will review your experience and recommend the most suitable track.'],
            ]),
        ], $siteId);

        // 5. Courses Curriculum Modules
        $courseModules = [
            'enterprise-software-architecture' => [
                ['itemTitle' => 'Module 1: Domain Boundaries & Modularity', 'itemSubtitle' => 'Weeks 1–3', 'itemDescription' => 'Domain boundaries, modular monoliths, and evolutionary architecture.'],
                ['itemTitle' => 'Module 2: Event-Driven Integration', 'itemSubtitle' => 'Weeks 4–6', 'itemDescription' => 'Asynchronous messaging, idempotency, and distributed consistency patterns.'],
                ['itemTitle' => 'Module 3: Observability & Reliability', 'itemSubtitle' => 'Weeks 7–9', 'itemDescription' => 'SLOs, distributed tracing, and failure-mode engineering.'],
                ['itemTitle' => 'Module 4: Capstone Architecture Review', 'itemSubtitle' => 'Weeks 10–12', 'itemDescription' => 'Peer-reviewed Architecture Decision Records and technical governance.'],
            ],
            'applied-data-science-foundations' => [
                ['itemTitle' => 'Module 1: Statistical Inference', 'itemSubtitle' => 'Weeks 1–3', 'itemDescription' => 'Sampling, hypothesis testing, and experimental design.'],
                ['itemTitle' => 'Module 2: Supervised & Unsupervised Modelling', 'itemSubtitle' => 'Weeks 4–7', 'itemDescription' => 'Regression, classification, and reproducible feature pipelines.'],
                ['itemTitle' => 'Module 3: Evaluation & Applied Capstone', 'itemSubtitle' => 'Weeks 8–10', 'itemDescription' => 'Model validation, drift monitoring, and executive communication.'],
            ],
            'applied-artificial-intelligence-systems' => [
                ['itemTitle' => 'Module 1: Foundation Models & Structured Outputs', 'itemSubtitle' => 'Weeks 1–2', 'itemDescription' => 'Model capabilities, prompting patterns, and schema-constrained generation.'],
                ['itemTitle' => 'Module 2: Retrieval & Agentic Orchestration', 'itemSubtitle' => 'Weeks 3–5', 'itemDescription' => 'RAG architectures, tool calling, and automated evaluation suites.'],
                ['itemTitle' => 'Module 3: Governance & Production Safety', 'itemSubtitle' => 'Weeks 6–8', 'itemDescription' => 'Guardrails, observability, and enterprise deployment patterns.'],
            ],
        ];

        foreach ($courseModules as $slug => $rows) {
            $this->saveEntry('courses', $slug, [
                'curriculumModules' => $matrix('curriculumModule', $rows),
            ], $siteId);
        }

        return true;
    }

    public function safeDown(): bool
    {
        return true;
    }

    private function saveGlobal(string $handle, array $fields): void
    {
        $set = Craft::$app->getGlobals()->getSetByHandle($handle);
        if (!$set) {
            return;
        }
        $set->setFieldValues($fields);
        Craft::$app->getElements()->saveElement($set);
    }

    private function saveEntry(string $section, ?string $slug, array $fields, int $siteId): void
    {
        $q = Entry::find()->section($section)->siteId($siteId)->status(null);
        if ($slug !== null) {
            $q->slug($slug);
        }
        $entry = $q->one();
        if (!$entry) {
            return;
        }
        $entry->setFieldValues($fields);
        Craft::$app->getElements()->saveElement($entry);
    }
}
