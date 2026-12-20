<?php

namespace craft\contentmigrations;

use Craft;
use craft\ckeditor\Field as CkeditorField;
use craft\db\Migration;
use craft\fieldlayoutelements\assets\AssetTitleField;
use craft\fieldlayoutelements\CustomField;
use craft\fieldlayoutelements\entries\EntryTitleField;
use craft\fields\Assets;
use craft\fields\Categories;
use craft\fields\Date;
use craft\fields\Dropdown;
use craft\fields\Email;
use craft\fields\Entries;
use craft\fields\Lightswitch;
use craft\fields\Matrix;
use craft\fields\PlainText;
use craft\fields\Table;
use craft\fields\Url;
use craft\fs\Local;
use craft\models\CategoryGroup;
use craft\models\CategoryGroup_SiteSettings;
use craft\models\EntryType;
use craft\models\FieldLayout;
use craft\models\FieldLayoutTab;
use craft\elements\GlobalSet;
use craft\models\Section;
use craft\models\Section_SiteSettings;
use craft\models\Volume;

/**
 * Configures Craft CMS 5 filesystems, volumes, fields, entry types,
 * sections, category groups, and global sets for Atlas Learning Academy.
 */
class m261220_000002_configure_craft_schema extends Migration
{
    private array $fields = [];
    private array $entryTypes = [];

    public function safeUp(): bool
    {
        $siteId = Craft::$app->getSites()->getPrimarySite()->id;

        // 1. Filesystem & Asset Volume
        $fs = Craft::$app->getFs()->getFilesystemByHandle('uploads');
        if (!$fs) {
            $fs = new Local([
                'name' => 'Uploads',
                'handle' => 'uploads',
                'hasUrls' => true,
                'url' => '@web/uploads',
                'path' => '@webroot/uploads',
            ]);
            Craft::$app->getFs()->saveFilesystem($fs);
        }

        $volume = Craft::$app->getVolumes()->getVolumeByHandle('media');
        if (!$volume) {
            $volume = new Volume([
                'name' => 'Media Library',
                'handle' => 'media',
                'fsHandle' => 'uploads',
                'transformFsHandle' => 'uploads',
            ]);
            $volumeLayout = new FieldLayout(['type' => \craft\elements\Asset::class]);
            $tab = new FieldLayoutTab([
                'name' => 'Content',
                'layout' => $volumeLayout,
                'elements' => [new AssetTitleField()],
            ]);
            $volumeLayout->setTabs([$tab]);
            $volume->setFieldLayout($volumeLayout);
            Craft::$app->getVolumes()->saveVolume($volume);
        }

        // 2. Basic & Reusable Fields (first pass, before relational/matrix fields)
        $this->ensureField(PlainText::class, 'heroEyebrow', 'Hero Eyebrow', ['instructions' => 'Short uppercase label above the main hero heading.']);
        $this->ensureField(PlainText::class, 'heroHeading', 'Hero Heading', ['instructions' => 'Primary display headline for the hero banner.']);
        $this->ensureField(PlainText::class, 'heroSubheading', 'Hero Subheading', ['multiline' => true, 'initialRows' => 3, 'instructions' => 'Supporting summary paragraph under the hero headline.']);
        $this->ensureField(PlainText::class, 'heroPrimaryCtaLabel', 'Primary CTA Label');
        $this->ensureField(PlainText::class, 'heroPrimaryCtaUrl', 'Primary CTA URL');
        $this->ensureField(PlainText::class, 'heroSecondaryCtaLabel', 'Secondary CTA Label');
        $this->ensureField(PlainText::class, 'heroSecondaryCtaUrl', 'Secondary CTA URL');

        $this->ensureField(Assets::class, 'heroImage', 'Hero Image', [
            'sources' => ['volume:' . $volume->uid],
            'maxRelations' => 1,
            'allowedKinds' => ['image'],
            'restrictFiles' => true,
            'defaultUploadLocationSource' => 'volume:' . $volume->uid,
        ]);
        $this->ensureField(Assets::class, 'featuredImage', 'Featured Image', [
            'sources' => ['volume:' . $volume->uid],
            'maxRelations' => 1,
            'allowedKinds' => ['image'],
            'restrictFiles' => true,
            'defaultUploadLocationSource' => 'volume:' . $volume->uid,
        ]);

        $this->ensureField(PlainText::class, 'shortDescription', 'Short Description', ['multiline' => true, 'initialRows' => 3, 'instructions' => 'Concise summary used in cards and listings.']);
        $this->ensureField(CkeditorField::class, 'bodyContent', 'Body Content', ['instructions' => 'Main editorial or descriptive content.']);

        // Course fields
        $this->ensureField(Dropdown::class, 'courseLevel', 'Course Level', [
            'options' => [
                ['label' => 'Foundation', 'value' => 'Foundation', 'default' => true],
                ['label' => 'Intermediate', 'value' => 'Intermediate', 'default' => false],
                ['label' => 'Advanced', 'value' => 'Advanced', 'default' => false],
                ['label' => 'Executive', 'value' => 'Executive', 'default' => false],
            ],
        ]);
        $this->ensureField(PlainText::class, 'courseDuration', 'Duration', ['placeholder' => 'e.g. 12 Weeks · Part-time']);
        $this->ensureField(Dropdown::class, 'deliveryMode', 'Delivery Mode', [
            'options' => [
                ['label' => 'Live Online', 'value' => 'Live Online', 'default' => true],
                ['label' => 'Hybrid', 'value' => 'Hybrid', 'default' => false],
                ['label' => 'On-Campus', 'value' => 'On-Campus', 'default' => false],
                ['label' => 'Self-Paced', 'value' => 'Self-Paced', 'default' => false],
            ],
        ]);
        $this->ensureField(Date::class, 'nextCohortDate', 'Next Cohort Start Date');
        $this->ensureField(Lightswitch::class, 'isFeatured', 'Featured on Homepage');
        $this->ensureField(Table::class, 'learningOutcomes', 'Learning Outcomes', [
            'columns' => [
                'col1' => ['heading' => 'Outcome', 'handle' => 'outcome', 'type' => 'singleline', 'width' => '100%'],
            ],
            'addRowLabel' => 'Add outcome',
        ]);
        $this->ensureField(CkeditorField::class, 'prerequisites', 'Prerequisites');

        // Instructor fields
        $this->ensureField(PlainText::class, 'professionalTitle', 'Professional Title', ['placeholder' => 'e.g. Principal AI Architect & Senior Lecturer']);
        $this->ensureField(CkeditorField::class, 'biography', 'Biography');
        $this->ensureField(Table::class, 'qualifications', 'Qualifications', [
            'columns' => [
                'col1' => ['heading' => 'Degree / Credential', 'handle' => 'qualification', 'type' => 'singleline', 'width' => '55%'],
                'col2' => ['heading' => 'Institution', 'handle' => 'institution', 'type' => 'singleline', 'width' => '45%'],
            ],
            'addRowLabel' => 'Add qualification',
        ]);
        $this->ensureField(Table::class, 'areasOfExpertise', 'Areas of Expertise', [
            'columns' => [
                'col1' => ['heading' => 'Expertise Area', 'handle' => 'area', 'type' => 'singleline', 'width' => '100%'],
            ],
            'addRowLabel' => 'Add area',
        ]);
        $this->ensureField(CkeditorField::class, 'experienceSummary', 'Professional Experience');
        $this->ensureField(Url::class, 'linkedinUrl', 'LinkedIn Profile URL');
        $this->ensureField(Url::class, 'githubUrl', 'GitHub URL');
        $this->ensureField(Url::class, 'youtubeUrl', 'YouTube URL');
        $this->ensureField(Url::class, 'xUrl', 'X / Twitter URL');

        // Resource & Event fields
        $this->ensureField(PlainText::class, 'readingTime', 'Reading Time', ['placeholder' => 'e.g. 7 min read']);
        $this->ensureField(PlainText::class, 'downloadableMaterialUrl', 'Learning Material URL');
        $this->ensureField(Date::class, 'deadlineDate', 'Application Deadline');
        $this->ensureField(Date::class, 'eventStartDate', 'Event Start Date & Time', ['showTime' => true]);
        $this->ensureField(Date::class, 'eventEndDate', 'Event End Date & Time', ['showTime' => true]);
        $this->ensureField(PlainText::class, 'eventLocation', 'Event Location');
        $this->ensureField(PlainText::class, 'eventRegistrationUrl', 'Registration / Enquiry URL');

        // About & Admissions fields
        $this->ensureField(CkeditorField::class, 'missionStatement', 'Mission Statement');
        $this->ensureField(CkeditorField::class, 'visionStatement', 'Vision Statement');
        $this->ensureField(CkeditorField::class, 'educationalPhilosophy', 'Educational Philosophy');
        $this->ensureField(CkeditorField::class, 'historyOverview', 'Institutional History');
        $this->ensureField(PlainText::class, 'categoryIcon', 'Icon Identifier');

        // CTA & SEO fields
        $this->ensureField(PlainText::class, 'ctaHeading', 'CTA Heading');
        $this->ensureField(PlainText::class, 'ctaBody', 'CTA Description', ['multiline' => true, 'initialRows' => 2]);
        $this->ensureField(PlainText::class, 'ctaButtonLabel', 'CTA Button Label');
        $this->ensureField(PlainText::class, 'ctaButtonUrl', 'CTA Button URL');

        $this->ensureField(PlainText::class, 'seoTitle', 'SEO Title', ['instructions' => 'Overrides the default page title in search results (50-60 characters).']);
        $this->ensureField(PlainText::class, 'seoDescription', 'SEO Meta Description', ['multiline' => true, 'initialRows' => 2, 'instructions' => 'Concise summary for search engines and social shares (140-160 characters).']);
        $this->ensureField(Assets::class, 'seoImage', 'Social Share Image', [
            'sources' => ['volume:' . $volume->uid],
            'maxRelations' => 1,
            'allowedKinds' => ['image'],
            'restrictFiles' => true,
        ]);
        $this->ensureField(Lightswitch::class, 'seoNoIndex', 'Exclude from Search Engines (noindex)');

        // Global fields
        $this->ensureField(PlainText::class, 'institutionName', 'Institution Name');
        $this->ensureField(PlainText::class, 'tagline', 'Institution Tagline');
        $this->ensureField(Email::class, 'primaryEmail', 'Primary Email');
        $this->ensureField(Email::class, 'admissionsEmail', 'Admissions Email');
        $this->ensureField(PlainText::class, 'phone', 'Telephone');
        $this->ensureField(PlainText::class, 'campusAddress', 'Campus Address', ['multiline' => true, 'initialRows' => 2]);
        $this->ensureField(PlainText::class, 'cityCountry', 'City & Country');
        $this->ensureField(PlainText::class, 'officeHours', 'Office Hours');
        $this->ensureField(PlainText::class, 'footerSummary', 'Footer Summary', ['multiline' => true, 'initialRows' => 3]);
        $this->ensureField(PlainText::class, 'copyrightText', 'Copyright Notice');
        $this->ensureField(Lightswitch::class, 'enableAnalytics', 'Enable Analytics Tracking');
        $this->ensureField(PlainText::class, 'ga4MeasurementIdOverride', 'GA4 Measurement ID Override');
        $this->ensureField(PlainText::class, 'gtmContainerIdOverride', 'GTM Container ID Override');
        $this->ensureField(PlainText::class, 'cookieBannerHeading', 'Cookie Banner Heading');
        $this->ensureField(PlainText::class, 'cookieBannerText', 'Cookie Banner Message', ['multiline' => true, 'initialRows' => 3]);

        // Matrix block sub-fields
        $this->ensureField(PlainText::class, 'itemTitle', 'Title');
        $this->ensureField(PlainText::class, 'itemSubtitle', 'Subtitle / Label');
        $this->ensureField(PlainText::class, 'itemDescription', 'Description', ['multiline' => true, 'initialRows' => 3]);
        $this->ensureField(PlainText::class, 'itemUrl', 'URL');
        $this->ensureField(Lightswitch::class, 'openInNewTab', 'Open in New Tab');

        // 3. Matrix Fields (using Craft 5 Entry Types)
        $curriculumType = $this->ensureEntryType('curriculumModule', 'Curriculum Module', [
            ['Content', ['itemTitle', 'itemSubtitle', 'itemDescription']],
        ], false);
        $this->ensureField(Matrix::class, 'curriculumModules', 'Curriculum Overview', [
            'entryTypes' => [$curriculumType],
        ]);

        $featurePointType = $this->ensureEntryType('featurePoint', 'Feature Point', [
            ['Content', ['itemTitle', 'itemSubtitle', 'itemDescription']],
        ], false);
        $this->ensureField(Matrix::class, 'whyAtlasPoints', 'Why Learn With Atlas', [
            'entryTypes' => [$featurePointType],
        ]);

        $testimonialType = $this->ensureEntryType('testimonialItem', 'Testimonial', [
            ['Content', ['itemDescription', 'itemTitle', 'itemSubtitle']],
        ], false);
        $this->ensureField(Matrix::class, 'testimonials', 'Student Testimonials (Demonstration)', [
            'entryTypes' => [$testimonialType],
            'instructions' => 'Clearly identified demonstration testimonials for layout preview.',
        ]);

        $valueType = $this->ensureEntryType('valueItem', 'Institutional Value', [
            ['Content', ['itemTitle', 'itemDescription']],
        ], false);
        $this->ensureField(Matrix::class, 'valuesList', 'Institutional Values', [
            'entryTypes' => [$valueType],
        ]);

        $milestoneType = $this->ensureEntryType('milestoneItem', 'History Milestone', [
            ['Content', ['itemSubtitle', 'itemTitle', 'itemDescription']],
        ], false);
        $this->ensureField(Matrix::class, 'historyMilestones', 'Institutional Milestones', [
            'entryTypes' => [$milestoneType],
        ]);

        $stepType = $this->ensureEntryType('stepItem', 'Application Step', [
            ['Content', ['itemSubtitle', 'itemTitle', 'itemDescription']],
        ], false);
        $this->ensureField(Matrix::class, 'applicationSteps', 'Application Process Steps', [
            'entryTypes' => [$stepType],
        ]);

        $faqType = $this->ensureEntryType('faqItem', 'FAQ Item', [
            ['Content', ['itemTitle', 'itemDescription']],
        ], false);
        $this->ensureField(Matrix::class, 'faqItems', 'Frequently Asked Questions', [
            'entryTypes' => [$faqType],
        ]);

        $navLinkType = $this->ensureEntryType('navLink', 'Navigation Link', [
            ['Content', ['itemTitle', 'itemUrl', 'openInNewTab']],
        ], false);
        $this->ensureField(Matrix::class, 'headerLinks', 'Header Navigation Links', [
            'entryTypes' => [$navLinkType],
        ]);
        $this->ensureField(Matrix::class, 'quickLinks', 'Footer Quick Links', [
            'entryTypes' => [$navLinkType],
        ]);
        $this->ensureField(Matrix::class, 'programmeLinks', 'Footer Programme Links', [
            'entryTypes' => [$navLinkType],
        ]);

        // 4. Category Groups (create before relational Category fields)
        $courseCatGroup = $this->ensureCategoryGroup('courseCategories', 'Course Categories', 'courses/category/{slug}', 'courses/index', $siteId, [
            'shortDescription', 'categoryIcon', 'featuredImage',
        ]);
        $resourceCatGroup = $this->ensureCategoryGroup('resourceCategories', 'Resource Categories', 'resources/category/{slug}', 'resources/index', $siteId, [
            'shortDescription',
        ]);
        $announcementCatGroup = $this->ensureCategoryGroup('announcementCategories', 'Announcement Categories', 'news/category/{slug}', 'news/index', $siteId, [
            'shortDescription',
        ]);

        // 5. Relational Fields (Categories & Entries)
        $this->ensureField(Categories::class, 'courseCategories', 'Course Category', [
            'source' => 'group:' . $courseCatGroup->uid,
        ]);
        $this->ensureField(Categories::class, 'resourceCategories', 'Resource Category', [
            'source' => 'group:' . $resourceCatGroup->uid,
        ]);
        $this->ensureField(Categories::class, 'announcementCategories', 'Announcement Category', [
            'source' => 'group:' . $announcementCatGroup->uid,
        ]);

        // Create Channel Sections first (with placeholder/basic entry types) or create Entry Types & Sections
        $instructorEntryType = $this->ensureEntryType('instructor', 'Instructor', [
            ['Profile', ['professionalTitle', 'featuredImage', 'shortDescription', 'biography']],
            ['Credentials & Experience', ['qualifications', 'areasOfExpertise', 'experienceSummary', 'linkedinUrl']],
            ['SEO', ['seoTitle', 'seoDescription', 'seoImage', 'seoNoIndex']],
        ], true);
        $instructorsSection = $this->ensureChannel('instructors', 'Instructors', 'instructors/{slug}', 'instructors/_entry', [$instructorEntryType], $siteId);

        $this->ensureField(Entries::class, 'courseInstructors', 'Instructors', [
            'sources' => ['section:' . $instructorsSection->uid],
        ]);
        $this->ensureField(Entries::class, 'resourceAuthor', 'Author', [
            'sources' => ['section:' . $instructorsSection->uid],
            'maxRelations' => 1,
        ]);
        $this->ensureField(Entries::class, 'leadershipTeam', 'Leadership Faculty', [
            'sources' => ['section:' . $instructorsSection->uid],
        ]);

        $courseEntryType = $this->ensureEntryType('course', 'Course', [
            ['Overview', ['courseCategories', 'shortDescription', 'featuredImage', 'bodyContent']],
            ['Programme Details', ['courseInstructors', 'courseLevel', 'courseDuration', 'deliveryMode', 'nextCohortDate', 'isFeatured']],
            ['Curriculum & Outcomes', ['learningOutcomes', 'prerequisites', 'curriculumModules']],
            ['CTA & SEO', ['ctaHeading', 'ctaButtonLabel', 'seoTitle', 'seoDescription', 'seoImage', 'seoNoIndex']],
        ], true);
        $coursesSection = $this->ensureChannel('courses', 'Courses', 'courses/{slug}', 'courses/_entry', [$courseEntryType], $siteId);

        $this->ensureField(Entries::class, 'relatedProgrammes', 'Related Programmes', [
            'sources' => ['section:' . $coursesSection->uid],
        ]);

        $resourceEntryType = $this->ensureEntryType('resource', 'Learning Resource', [
            ['Content', ['resourceCategories', 'resourceAuthor', 'readingTime', 'featuredImage', 'shortDescription', 'bodyContent', 'downloadableMaterialUrl']],
            ['Related & SEO', ['relatedProgrammes', 'seoTitle', 'seoDescription', 'seoImage', 'seoNoIndex']],
        ], true);
        $this->ensureChannel('resources', 'Learning Resources', 'resources/{slug}', 'resources/_entry', [$resourceEntryType], $siteId);

        $announcementEntryType = $this->ensureEntryType('announcement', 'Announcement', [
            ['Content', ['announcementCategories', 'deadlineDate', 'featuredImage', 'shortDescription', 'bodyContent']],
            ['Related & SEO', ['relatedProgrammes', 'seoTitle', 'seoDescription', 'seoImage', 'seoNoIndex']],
        ], true);
        $this->ensureChannel('announcements', 'Announcements', 'news/{slug}', 'news/_entry', [$announcementEntryType], $siteId);

        $eventEntryType = $this->ensureEntryType('event', 'Event', [
            ['Event Details', ['eventStartDate', 'eventEndDate', 'eventLocation', 'eventRegistrationUrl', 'featuredImage', 'shortDescription', 'bodyContent']],
            ['Related & SEO', ['relatedProgrammes', 'seoTitle', 'seoDescription', 'seoImage', 'seoNoIndex']],
        ], true);
        $this->ensureChannel('events', 'Events', 'events/{slug}', 'events/_entry', [$eventEntryType], $siteId);

        // 6. Single Sections (Pages)
        $homeType = $this->ensureEntryType('homePage', 'Homepage', [
            ['Hero', ['heroEyebrow', 'heroHeading', 'heroSubheading', 'heroImage', 'heroPrimaryCtaLabel', 'heroPrimaryCtaUrl', 'heroSecondaryCtaLabel', 'heroSecondaryCtaUrl']],
            ['Academy Introduction', ['shortDescription', 'bodyContent']],
            ['Highlights & Testimonials', ['whyAtlasPoints', 'testimonials']],
            ['Admissions CTA', ['ctaHeading', 'ctaBody', 'ctaButtonLabel', 'ctaButtonUrl']],
            ['SEO', ['seoTitle', 'seoDescription', 'seoImage']],
        ], true);
        $this->ensureSingle('home', 'Homepage', '__home__', 'index', $homeType, $siteId);

        $aboutType = $this->ensureEntryType('aboutPage', 'About Us', [
            ['Hero & Introduction', ['heroEyebrow', 'heroHeading', 'heroSubheading', 'featuredImage', 'bodyContent']],
            ['Mission, Vision & Philosophy', ['missionStatement', 'visionStatement', 'educationalPhilosophy']],
            ['Leadership, Values & History', ['leadershipTeam', 'valuesList', 'historyOverview', 'historyMilestones']],
            ['SEO', ['seoTitle', 'seoDescription', 'seoImage']],
        ], true);
        $this->ensureSingle('about', 'About Us', 'about', 'pages/about', $aboutType, $siteId);

        $admissionsType = $this->ensureEntryType('admissionsPage', 'Admissions', [
            ['Overview', ['heroEyebrow', 'heroHeading', 'heroSubheading', 'bodyContent']],
            ['Application Process & FAQs', ['applicationSteps', 'faqItems']],
            ['CTA & SEO', ['ctaHeading', 'ctaBody', 'ctaButtonLabel', 'ctaButtonUrl', 'seoTitle', 'seoDescription', 'seoImage']],
        ], true);
        $this->ensureSingle('admissions', 'Admissions', 'admissions', 'pages/admissions', $admissionsType, $siteId);

        $contactType = $this->ensureEntryType('contactPage', 'Contact', [
            ['Content', ['heroEyebrow', 'heroHeading', 'heroSubheading', 'bodyContent']],
            ['SEO', ['seoTitle', 'seoDescription', 'seoImage']],
        ], true);
        $this->ensureSingle('contact', 'Contact', 'contact', 'pages/contact', $contactType, $siteId);

        $legalType = $this->ensureEntryType('legalPage', 'Legal Page', [
            ['Content', ['shortDescription', 'bodyContent']],
            ['SEO', ['seoTitle', 'seoDescription', 'seoNoIndex']],
        ], true);
        $this->ensureSingle('privacyPolicy', 'Privacy Policy', 'privacy-policy', 'pages/legal', $legalType, $siteId);

        // 7. Global Sets
        $this->ensureGlobalSet('siteSettings', 'Site Settings', ['institutionName', 'tagline', 'seoDescription']);
        $this->ensureGlobalSet('contactInformation', 'Contact Information', ['primaryEmail', 'admissionsEmail', 'phone', 'campusAddress', 'cityCountry', 'officeHours']);
        $this->ensureGlobalSet('socialMedia', 'Social Media', ['linkedinUrl', 'githubUrl', 'youtubeUrl', 'xUrl']);
        $this->ensureGlobalSet('navigation', 'Navigation', ['headerLinks']);
        $this->ensureGlobalSet('footerSettings', 'Footer Settings', ['footerSummary', 'copyrightText', 'quickLinks', 'programmeLinks']);
        $this->ensureGlobalSet('analyticsConfiguration', 'Analytics Configuration', ['enableAnalytics', 'ga4MeasurementIdOverride', 'gtmContainerIdOverride', 'cookieBannerHeading', 'cookieBannerText']);

        return true;
    }

    public function safeDown(): bool
    {
        return true;
    }

    private function ensureField(string $class, string $handle, string $name, array $config = []): object
    {
        $existing = Craft::$app->getFields()->getFieldByHandle($handle);
        if ($existing) {
            $this->fields[$handle] = $existing;
            return $existing;
        }

        $instructions = $config['instructions'] ?? null;
        unset($config['instructions']);

        $field = new $class(array_merge([
            'name' => $name,
            'handle' => $handle,
            'instructions' => $instructions,
        ], $config));

        if (!Craft::$app->getFields()->saveField($field)) {
            throw new \RuntimeException("Failed to save field {$handle}: " . json_encode($field->getErrors()));
        }

        $this->fields[$handle] = $field;
        return $field;
    }

    private function ensureEntryType(string $handle, string $name, array $tabsSpec, bool $hasTitleField = true): EntryType
    {
        $existing = Craft::$app->getEntries()->getEntryTypeByHandle($handle);
        if ($existing) {
            $this->entryTypes[$handle] = $existing;
            return $existing;
        }

        $entryType = new EntryType([
            'name' => $name,
            'handle' => $handle,
            'hasTitleField' => $hasTitleField,
        ]);

        $layout = new FieldLayout(['type' => \craft\elements\Entry::class]);
        $tabs = [];
        foreach ($tabsSpec as $idx => [$tabName, $fieldHandles]) {
            $elements = [];
            if ($idx === 0 && $hasTitleField) {
                $elements[] = new EntryTitleField();
            }
            foreach ($fieldHandles as $fh) {
                if (isset($this->fields[$fh])) {
                    $elements[] = new CustomField($this->fields[$fh]);
                }
            }
            $tabs[] = new FieldLayoutTab([
                'name' => $tabName,
                'layout' => $layout,
                'elements' => $elements,
            ]);
        }
        $layout->setTabs($tabs);
        $entryType->setFieldLayout($layout);

        if (!Craft::$app->getEntries()->saveEntryType($entryType)) {
            throw new \RuntimeException("Failed to save entry type {$handle}: " . json_encode($entryType->getErrors()));
        }

        $this->entryTypes[$handle] = $entryType;
        return $entryType;
    }

    private function ensureCategoryGroup(string $handle, string $name, string $uriFormat, string $template, int $siteId, array $fieldHandles): CategoryGroup
    {
        $existing = Craft::$app->getCategories()->getGroupByHandle($handle);
        if ($existing) {
            return $existing;
        }

        $group = new CategoryGroup([
            'name' => $name,
            'handle' => $handle,
            'siteSettings' => [
                $siteId => new CategoryGroup_SiteSettings([
                    'siteId' => $siteId,
                    'hasUrls' => true,
                    'uriFormat' => $uriFormat,
                    'template' => $template,
                ]),
            ],
        ]);

        $layout = new FieldLayout(['type' => \craft\elements\Category::class]);
        $elements = [];
        foreach ($fieldHandles as $fh) {
            if (isset($this->fields[$fh])) {
                $elements[] = new CustomField($this->fields[$fh]);
            }
        }
        $layout->setTabs([
            new FieldLayoutTab([
                'name' => 'Content',
                'layout' => $layout,
                'elements' => $elements,
            ]),
        ]);
        $group->setFieldLayout($layout);

        if (!Craft::$app->getCategories()->saveGroup($group)) {
            throw new \RuntimeException("Failed to save category group {$handle}: " . json_encode($group->getErrors()));
        }

        return $group;
    }

    private function ensureChannel(string $handle, string $name, string $uriFormat, string $template, array $entryTypes, int $siteId): Section
    {
        $existing = Craft::$app->getEntries()->getSectionByHandle($handle);
        if ($existing) {
            return $existing;
        }

        $section = new Section([
            'name' => $name,
            'handle' => $handle,
            'type' => Section::TYPE_CHANNEL,
            'siteSettings' => [
                $siteId => new Section_SiteSettings([
                    'siteId' => $siteId,
                    'enabledByDefault' => true,
                    'hasUrls' => true,
                    'uriFormat' => $uriFormat,
                    'template' => $template,
                ]),
            ],
        ]);
        $section->setEntryTypes($entryTypes);

        if (!Craft::$app->getEntries()->saveSection($section)) {
            throw new \RuntimeException("Failed to save channel {$handle}: " . json_encode($section->getErrors()));
        }

        return $section;
    }

    private function ensureSingle(string $handle, string $name, string $uriFormat, string $template, EntryType $entryType, int $siteId): Section
    {
        $existing = Craft::$app->getEntries()->getSectionByHandle($handle);
        if ($existing) {
            return $existing;
        }

        $section = new Section([
            'name' => $name,
            'handle' => $handle,
            'type' => Section::TYPE_SINGLE,
            'siteSettings' => [
                $siteId => new Section_SiteSettings([
                    'siteId' => $siteId,
                    'enabledByDefault' => true,
                    'hasUrls' => true,
                    'uriFormat' => $uriFormat,
                    'template' => $template,
                ]),
            ],
        ]);
        $section->setEntryTypes([$entryType]);

        if (!Craft::$app->getEntries()->saveSection($section)) {
            throw new \RuntimeException("Failed to save single {$handle}: " . json_encode($section->getErrors()));
        }

        return $section;
    }

    private function ensureGlobalSet(string $handle, string $name, array $fieldHandles): GlobalSet
    {
        $existing = Craft::$app->getGlobals()->getSetByHandle($handle);
        if ($existing) {
            return $existing;
        }

        $set = new GlobalSet([
            'name' => $name,
            'handle' => $handle,
        ]);

        $layout = new FieldLayout(['type' => GlobalSet::class]);
        $elements = [];
        foreach ($fieldHandles as $fh) {
            if (isset($this->fields[$fh])) {
                $elements[] = new CustomField($this->fields[$fh]);
            }
        }
        $layout->setTabs([
            new FieldLayoutTab([
                'name' => 'Settings',
                'layout' => $layout,
                'elements' => $elements,
            ]),
        ]);
        $set->setFieldLayout($layout);

        if (!Craft::$app->getGlobals()->saveSet($set)) {
            throw new \RuntimeException("Failed to save global set {$handle}: " . json_encode($set->getErrors()));
        }

        return $set;
    }
}
