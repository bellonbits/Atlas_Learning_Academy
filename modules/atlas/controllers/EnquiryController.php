<?php

namespace modules\atlas\controllers;

use Craft;
use craft\elements\Entry;
use craft\web\Controller;
use yii\base\DynamicModel;
use yii\web\Response;

/**
 * Handles General Contact and Programme Enquiry form submissions.
 */
class EnquiryController extends Controller
{
    /**
     * Allow anonymous site visitors to submit enquiries.
     */
    protected array|int|bool $allowAnonymous = ['submit'];

    /**
     * Validates, stores, and acknowledges an enquiry submission.
     */
    public function actionSubmit(): ?Response
    {
        $this->requirePostRequest();

        $request = Craft::$app->getRequest();
        $isAjax = $request->getAcceptsJson();

        // Honeypot spam prevention: bots often fill hidden fields
        $honeypot = trim((string)$request->getBodyParam('website_url', ''));
        if ($honeypot !== '') {
            if ($isAjax) {
                return $this->asJson([
                    'success' => true,
                    'message' => 'Thank you. Your enquiry has been received.',
                ]);
            }
            Craft::$app->getSession()->setNotice('Thank you. Your enquiry has been received.');
            return $this->redirectToPostedUrl();
        }

        $data = [
            'fullName' => trim((string)$request->getBodyParam('fullName', '')),
            'email' => trim((string)$request->getBodyParam('email', '')),
            'phone' => trim((string)$request->getBodyParam('phone', '')),
            'enquiryType' => trim((string)$request->getBodyParam('enquiryType', 'general')),
            'courseSlug' => trim((string)$request->getBodyParam('courseSlug', '')),
            'message' => trim((string)$request->getBodyParam('message', '')),
            'consent' => (bool)$request->getBodyParam('consent', false),
        ];

        $model = DynamicModel::validateData($data, [
            [['fullName', 'email', 'message'], 'required', 'message' => '{attribute} is required.'],
            ['fullName', 'string', 'min' => 2, 'max' => 120],
            ['email', 'email', 'message' => 'Please enter a valid email address.'],
            ['phone', 'string', 'max' => 40],
            ['enquiryType', 'in', 'range' => ['general', 'programme', 'admissions']],
            ['courseSlug', 'string', 'max' => 150],
            ['message', 'string', 'min' => 10, 'max' => 3000],
            ['consent', 'compare', 'compareValue' => true, 'message' => 'Please confirm you agree to our privacy policy.'],
        ]);

        if ($model->hasErrors()) {
            $errors = $model->getFirstErrors();
            if ($isAjax) {
                return $this->asJson([
                    'success' => false,
                    'message' => 'Please correct the highlighted fields.',
                    'errors' => $errors,
                ])->setStatusCode(422);
            }

            Craft::$app->getSession()->setError('Please correct the errors in the form and try again.');
            Craft::$app->getUrlManager()->setRouteParams([
                'enquiryErrors' => $errors,
                'enquiryValues' => $data,
            ]);
            return null;
        }

        $courseTitle = null;
        if ($data['courseSlug'] !== '') {
            $course = Entry::find()
                ->section('courses')
                ->slug($data['courseSlug'])
                ->one();
            $courseTitle = $course?->title;
        }

        // Persist submission in PostgreSQL
        $db = Craft::$app->getDb();
        $db->createCommand()->insert('{{%atlas_enquiries}}', [
            'fullName' => $data['fullName'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?: null,
            'enquiryType' => $data['enquiryType'],
            'courseSlug' => $data['courseSlug'] ?: null,
            'courseTitle' => $courseTitle,
            'message' => $data['message'],
            'ipAddress' => $request->getUserIP(),
            'userAgent' => substr((string)$request->getUserAgent(), 0, 255),
            'dateCreated' => gmdate('Y-m-d H:i:s'),
            'dateUpdated' => gmdate('Y-m-d H:i:s'),
        ])->execute();

        // Attempt optional email notification without failing the request if SMTP is unconfigured
        $recipient = \craft\helpers\App::env('ATLAS_CONTACT_EMAIL');
        if ($recipient) {
            try {
                $subject = sprintf(
                    '[Atlas Learning Academy] %s Enquiry from %s',
                    ucfirst($data['enquiryType']),
                    $data['fullName']
                );
                $body = sprintf(
                    "Name: %s\nEmail: %s\nPhone: %s\nType: %s\nProgramme: %s\n\nMessage:\n%s",
                    $data['fullName'],
                    $data['email'],
                    $data['phone'] ?: 'N/A',
                    $data['enquiryType'],
                    $courseTitle ?: ($data['courseSlug'] ?: 'N/A'),
                    $data['message']
                );
                Craft::$app->getMailer()
                    ->compose()
                    ->setTo($recipient)
                    ->setReplyTo([$data['email'] => $data['fullName']])
                    ->setSubject($subject)
                    ->setTextBody($body)
                    ->send();
            } catch (\Throwable $e) {
                Craft::warning('Enquiry email notification skipped: ' . $e->getMessage(), __METHOD__);
            }
        }

        if ($isAjax) {
            return $this->asJson([
                'success' => true,
                'message' => 'Thank you for contacting Atlas Learning Academy. Our admissions team will respond within one business day.',
            ]);
        }

        Craft::$app->getSession()->setNotice('Thank you for contacting Atlas Learning Academy. Our admissions team will respond within one business day.');
        return $this->redirectToPostedUrl();
    }
}
