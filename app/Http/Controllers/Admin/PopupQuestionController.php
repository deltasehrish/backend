<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePopupQuestionRequest;
use App\Models\PopupQuestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PopupQuestionController extends Controller
{
    /**
     * Every question, shown or hidden, in the order customers see them.
     */
    public function index(): View
    {
        return view('popup-questions.index', [
            'questions' => PopupQuestion::query()->ordered()->get(),
        ]);
    }

    /**
     * The form for adding a question.
     */
    public function create(): View
    {
        return view('popup-questions.create', [
            'popupQuestion' => new PopupQuestion,
            // Puts a new question at the end of the list by default.
            'nextSortOrder' => (int) PopupQuestion::max('sort_order') + 1,
        ]);
    }

    /**
     * Store a new question and its answer.
     */
    public function store(StorePopupQuestionRequest $request): RedirectResponse
    {
        \Illuminate\Support\Facades\Cache::forget('popup_questions_active_json');
        $popupQuestion = new PopupQuestion($request->questionAttributes());
        $popupQuestion->created_by = $request->user()->getKey();
        $popupQuestion->save();

        return redirect()->route('popup-questions.index')
            ->with('status', 'The question was added.');
    }

    /**
     * The form for editing a question.
     */
    public function edit(PopupQuestion $popupQuestion): View
    {
        return view('popup-questions.edit', ['popupQuestion' => $popupQuestion]);
    }

    /**
     * Update a question and its answer.
     */
    public function update(StorePopupQuestionRequest $request, PopupQuestion $popupQuestion): RedirectResponse
    {
        \Illuminate\Support\Facades\Cache::forget('popup_questions_active_json');
        $popupQuestion->update($request->questionAttributes());

        return redirect()->route('popup-questions.index')
            ->with('status', 'The question was updated.');
    }

    /**
     * Hide a question from customers, or show it again, without losing it.
     */
    public function toggle(PopupQuestion $popupQuestion): RedirectResponse
    {
        \Illuminate\Support\Facades\Cache::forget('popup_questions_active_json');
        $popupQuestion->forceFill(['is_active' => ! $popupQuestion->is_active])->save();

        return redirect()->route('popup-questions.index')->with(
            'status',
            $popupQuestion->is_active
                ? 'The question is shown to customers again.'
                : 'The question is now hidden from customers.'
        );
    }

    /**
     * Delete a question outright.
     */
    public function destroy(PopupQuestion $popupQuestion): RedirectResponse
    {
        \Illuminate\Support\Facades\Cache::forget('popup_questions_active_json');
        $popupQuestion->delete();

        return redirect()->route('popup-questions.index')
            ->with('status', 'The question was deleted.');
    }
}
