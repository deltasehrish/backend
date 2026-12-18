<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One question shown in the popup customers see when they open the app. The
 * active ones are listed in sort_order, and every one is answered with the
 * same two buttons.
 */
class PopupQuestion extends Model
{
    /**
     * The answers offered for every question. The admin marks one of them as
     * correct; nothing is stored when the customer picks one.
     *
     * @var list<string>
     */
    public const ANSWERS = ['Yes', 'No'];

    /**
     * The question that always closes the popup, after everything the admin
     * has written. It lives in code rather than the table so it can never be
     * edited, hidden, reordered or deleted from the panel.
     */
    public const CLOSING_QUESTION = 'Are you ready for AI trading?';

    public const CLOSING_ANSWER = 'Yes';

    /**
     * The fixed closing question as an unsaved model, so it can be rendered
     * and serialised the same way as the admin's own questions.
     */
    public static function closing(): self
    {
        return (new static)->forceFill([
            'question' => self::CLOSING_QUESTION,
            'correct_answer' => self::CLOSING_ANSWER,
            'sort_order' => null,
            'is_active' => true,
        ]);
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'question',
        'correct_answer',
        'sort_order',
        'is_active',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sort_order' => 0,
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * The admin who created it.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Limit the query to entries customers can see.
     *
     * @param  Builder<PopupQuestion>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Entries in the order they are listed.
     *
     * @param  Builder<PopupQuestion>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }
}
