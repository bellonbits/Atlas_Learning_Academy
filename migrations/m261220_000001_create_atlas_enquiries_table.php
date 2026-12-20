<?php

namespace craft\contentmigrations;

use craft\db\Migration;

/**
 * Creates the atlas_enquiries table for Contact and Programme Enquiry submissions.
 */
class m261220_000001_create_atlas_enquiries_table extends Migration
{
    public function safeUp(): bool
    {
        if (!$this->db->tableExists('{{%atlas_enquiries}}')) {
            $this->createTable('{{%atlas_enquiries}}', [
                'id' => $this->primaryKey(),
                'fullName' => $this->string(120)->notNull(),
                'email' => $this->string(255)->notNull(),
                'phone' => $this->string(40)->null(),
                'enquiryType' => $this->string(32)->notNull()->defaultValue('general'),
                'courseSlug' => $this->string(150)->null(),
                'courseTitle' => $this->string(255)->null(),
                'message' => $this->text()->notNull(),
                'ipAddress' => $this->string(45)->null(),
                'userAgent' => $this->string(255)->null(),
                'dateCreated' => $this->dateTime()->notNull(),
                'dateUpdated' => $this->dateTime()->notNull(),
            ]);

            $this->createIndex(null, '{{%atlas_enquiries}}', ['enquiryType']);
            $this->createIndex(null, '{{%atlas_enquiries}}', ['dateCreated']);
        }

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropTableIfExists('{{%atlas_enquiries}}');
        return true;
    }
}
