<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\UserIndexRequest;
use App\Models\User;
use App\Services\Export\ExcelExportService;
use App\Services\Export\PdfExportService;
use Symfony\Component\HttpFoundation\Response;

class UserExportController extends Controller
{
    public function __invoke(UserIndexRequest $request, ExcelExportService $excel, PdfExportService $pdf, string $format): Response
    {
        $users = User::with('roles')->search($request->validated('search'))->orderBy('name')->get();
        $filename = 'users-'.now()->format('Ymd-His').'.'.$format;

        if ($format === 'pdf') {
            return $pdf->download('exports.users', ['users' => $users], $filename);
        }

        return $excel->download($users, $filename, fn (User $user): array => [
            'Nama' => $user->name,
            'Email' => $user->email,
            'Role' => $user->roles->pluck('name')->implode(', '),
            'Status' => $user->is_active ? 'Aktif' : 'Nonaktif',
            'Dibuat' => $user->created_at?->format('d-m-Y H:i'),
        ]);
    }
}
