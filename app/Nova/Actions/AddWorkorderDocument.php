<?php

namespace App\Nova\Actions;

use App\Models\WorkorderDocument;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;

/**
 * Attach a document to a work order at ANY stage — deliberately including
 * after it has been closed, when invoices and delivery notes tend to arrive.
 */
class AddWorkorderDocument extends Action
{
    public function name()
    {
        return 'إضافة مستند / Add Document';
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        // Nova hands an action the raw upload, not a stored path — store it once.
        $path = \App\Support\ActionUpload::store($fields->file, 'workorders/documents');

        if (! $path) {
            return Action::danger('تعذّر حفظ الملف / The file could not be saved.');
        }

        foreach ($models as $workorder) {
            WorkorderDocument::create([
                'workorder_id' => $workorder->id,
                'title'        => $fields->title,
                'file'         => $path,
                'uploaded_by'  => auth()->id(),
            ]);
        }

        return Action::message('تم إرفاق المستند / Document attached.');
    }

    public function fields(NovaRequest $request)
    {
        return [
            Text::make('عنوان المستند / Title', 'title')->rules('required', 'max:255')
                ->help('مثال: فاتورة، محضر استلام، عرض سعر / e.g. invoice, delivery note, quotation'),
            File::make('الملف / File', 'file')->disk('public')->path('workorders/documents')
                ->rules('required', 'file', 'max:20480'),
        ];
    }

    public function authorizedToSee(\Illuminate\Http\Request $request)
    {
        $user = $request->user();

        return $user->hasRole('admin') || $user->hasRole('superadmin')
            || $user->hasRole('engineer_manager') || $user->hasRole('engineer');
    }

    public function authorizedToRun(\Illuminate\Http\Request $request, $model)
    {
        // Every work-order type: PPM, Supply and Services pick up invoices and
        // reports along the way just as Corrective does.
        return $this->authorizedToSee($request);
    }
}
