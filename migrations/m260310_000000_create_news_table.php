<?php
/**
 * =============================================================================
 * DATABASE MIGRATION: CREATE NEWS TABLE
 * =============================================================================
 *
 * Creates the `news` table in PostgreSQL with the following columns:
 *   - id         : Auto-incrementing primary key
 *   - title      : News article title (VARCHAR 255)
 *   - slug       : URL-friendly unique identifier (VARCHAR 255, UNIQUE INDEX)
 *   - content    : Full article content (TEXT)
 *   - author     : Author name (VARCHAR 255)
 *   - created_at : Timestamp of creation (defaults to current time)
 *
 * Run:    php yii migrate --migrationPath=@app/migrations
 * Revert: php yii migrate/down --migrationPath=@app/migrations
 *
 * @see https://www.yiiframework.com/doc/guide/2.0/en/db-migrations
 * =============================================================================
 */

use yii\db\Migration;

/**
 * Class m260310_000000_create_news_table
 *
 * Migration to create the news articles database table.
 */
class m260310_000000_create_news_table extends Migration
{
    /**
     * Table name constant — matches the value in config/params.php
     * so that both migration and repository reference the same table.
     *
     * @var string
     */
    private const TABLE_NAME = '{{%news}}';

    /**
     * Creates the news table with all required columns and indexes.
     *
     * @return bool Whether the migration was applied successfully
     */
    public function safeUp(): bool
    {
        $this->createTable(self::TABLE_NAME, [
            'id' => $this->primaryKey(),
            'title' => $this->string(255)->notNull()->comment('News article title'),
            'slug' => $this->string(255)->notNull()->unique()->comment('URL-friendly unique identifier'),
            'content' => $this->text()->notNull()->comment('Full article content'),
            'author' => $this->string(255)->notNull()->comment('Author name'),
            'created_at' => $this->timestamp()->defaultExpression('NOW()')->comment('Record creation timestamp'),
        ]);

        return true;
    }

    /**
     * Reverts the migration by dropping the news table.
     *
     * @return bool Whether the migration was reverted successfully
     */
    public function safeDown(): bool
    {
        $this->dropTable(self::TABLE_NAME);

        return true;
    }
}
