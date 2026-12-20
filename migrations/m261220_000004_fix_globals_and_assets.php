<?php

namespace craft\contentmigrations;

use Craft;
use craft\db\Migration;
use craft\elements\Asset;
use craft\elements\Entry;

/**
 * Fixes GlobalSet element saving (navigation, footer, contact, etc.)
 * and indexes real JPG photography assets into Craft's Media Library volume.
 */
class m261220_000004_fix_globals_and_assets extends Migration
{
    private array $assets = [];

    public function safeUp(): bool
    {
        $siteId = Craft::$app->getSites()->getPrimarySite()->id;

        // 1. Index JPG/PNG assets into Media Library volume
        $volume = Craft::$app->getVolumes()->getVolumeByHandle('media');
        $indexer = Craft::$app->getAssetIndexer();
        $uploadDir = Craft::getAlias('@webroot/uploads');

        foreach (glob($uploadDir . '/*.{jpg,jpeg,png}', GLOB_BRACE) as $filePath) {
            $filename = basename($filePath);
            $asset = Asset::find()->volumeId($volume->id)->filename($filename)->one();
            if (!$asset) {
                $session = $indexer->createIndexingSession([$volume]);
                $asset = $indexer->indexFile($volume, $filename, $session->id);
            }
            if ($asset) {
                $asset->title = ucwords(str_replace(['-', '.jpg', '.jpeg', '.png'], [' ', '', '', ''], $filename));
                $asset->alt = $asset->title . ' — Atlas Learning Academy';
                Craft::$app->getElements()->saveElement($asset);
                $this->assets[$filename] = $asset->id;
            }
        }

        // 2. Attach real images to Home & About singles
        $this->updateEntryFields('home', null, [
            'heroImage' => $this->assetId('hero-campus.jpg'),
        ], $siteId);

        $this->updateEntryFields('about', null, [
            'featuredImage' => $this->assetId('hero-campus.jpg'),
        ], $siteId);

        // 3. Attach portraits to Instructors
        $instructorMap = [
            'dr-elena-vance' => 'instructor-elena.jpg',
            'prof-marcus-okafor' => file_exists($uploadDir . '/instructor-marcus.jpg') ? 'instructor-marcus.jpg' : 'instructor-henrik.jpg',
            'dr-priya-nair' => 'instructor-priya.jpg',
            'henrik-lindqvist' => 'instructor-henrik.jpg',
        ];
        foreach ($instructorMap as $slug => $img) {
            $this->updateEntryFields('instructors', $slug, [
                'featuredImage' => $this->assetId($img),
            ], $siteId);
        }

        // 4. Attach editorial photos to Courses, Resources, Announcements, Events
        $courseImages = [
            'enterprise-software-architecture' => 'course-software.jpg',
            'applied-data-science-foundations' => 'course-ai-data.jpg',
            'applied-artificial-intelligence-systems' => 'course-ai-data.jpg',
            'cloud-infrastructure-engineering' => 'course-software.jpg',
            'executive-business-analytics' => 'course-ai-data.jpg',
            'enterprise-cybersecurity-governance' => 'course-software.jpg',
            'strategic-technology-management' => 'hero-campus.jpg',
            'fullstack-web-engineering' => 'course-software.jpg',
        ];
        foreach ($courseImages as $slug => $img) {
            $this->updateEntryFields('courses', $slug, [
                'featuredImage' => $this->assetId($img),
            ], $siteId);
        }

        foreach (Entry::find()->section('resources')->siteId($siteId)->all() as $res) {
            $res->setFieldValue('featuredImage', $this->assetId('course-ai-data.jpg'));
            Craft::$app->getElements()->saveElement($res);
        }

        foreach (Entry::find()->section('announcements')->siteId($siteId)->all() as $ann) {
            $ann->setFieldValue('featuredImage', $this->assetId('hero-campus.jpg'));
            Craft::$app->getElements()->saveElement($ann);
        }

        foreach (Entry::find()->section('events')->siteId($siteId)->all() as $ev) {
            $ev->setFieldValue('featuredImage', $this->assetId('hero-campus.jpg'));
            Craft::$app->getElements()->saveElement($ev);
        }

        // 5. Save GlobalSet content using Elements::saveElement()
        $this->saveGlobalContent('siteSettings', [
            'institutionName' => 'Atlas Learning Academy',
            'tagline' => 'International Executive & Technical Education',
            'seoDescription' => 'Atlas Learning Academy is an international education and training institution offering practitioner-led programmes in technology, data, and management.',
        ]);

        $this->saveGlobalContent('contactInformation', [
            'primaryEmail' => 'hello@atlasacademy.edu',
            'admissionsEmail' => 'admissions@atlasacademy.edu',
            'phone' => '+44 20 7946 0821',
            'campusAddress' => "42 Bloomsbury Square\nLondon WC1A 2RL",
            'cityCountry' => 'London, United Kingdom · Global Online',
            'officeHours' => 'Monday – Friday, 08:30 – 18:00 GMT',
        ]);

        $this->saveGlobalContent('socialMedia', [
            'linkedinUrl' => 'https://www.linkedin.com',
            'githubUrl' => 'https://github.com',
            'youtubeUrl' => 'https://www.youtube.com',
            'xUrl' => 'https://x.com',
        ]);

        $this->saveGlobalContent('navigation', [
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

        $this->saveGlobalContent('footerSettings', [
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

        $this->saveGlobalContent('analyticsConfiguration', [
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

    private function assetId(string $filename): array
    {
        return isset($this->assets[$filename]) ? [$this->assets[$filename]] : [];
    }

    private function updateEntryFields(string $section, ?string $slug, array $fields, int $siteId): void
    {
        $query = Entry::find()->section($section)->siteId($siteId)->status(null);
        if ($slug !== null) {
            $query->slug($slug);
        }
        $entry = $query->one();
        if (!$entry) {
            return;
        }
        $entry->setFieldValues($fields);
        if (!Craft::$app->getElements()->saveElement($entry)) {
            throw new \RuntimeException("Failed to update {$section}/{$slug}: " . json_encode($entry->getErrors()));
        }
    }

    private function saveGlobalContent(string $handle, array $fields): void
    {
        $set = Craft::$app->getGlobals()->getSetByHandle($handle);
        if (!$set) {
            return;
        }
        $set->setFieldValues($fields);
        if (!Craft::$app->getElements()->saveElement($set)) {
            throw new \RuntimeException("Failed to save global {$handle}: " . json_encode($set->getErrors()));
        }
    }
}
