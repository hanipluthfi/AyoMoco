<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LoanReturnApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        if (!Schema::hasTable('loan_returns')) {
            return response()->json([
                'success' => true,
                'data' => [],
            ]);
        }

        $hasLoans = Schema::hasTable('loans');
        $hasMembers = Schema::hasTable('members');
        $hasLoanReturnFine = Schema::hasColumn('loan_returns', 'fine');

        $query = DB::table('loan_returns as lr');

        $selects = [
            'lr.id',
            'lr.loan_id',
            'lr.return_date',
            'lr.status',
            'lr.approved_by',
            'lr.approved_at',
            'lr.notes',
            'lr.created_at',
            'lr.updated_at',
        ];

        if ($hasLoanReturnFine) {
            $selects[] = 'lr.fine';
        }

        if ($hasLoans) {
            $query->leftJoin('loans as l', 'l.id', '=', 'lr.loan_id');
            $selects[] = 'l.loan_code';
            $selects[] = 'l.loan_date';
            $selects[] = 'l.due_date';
            $selects[] = 'l.status as loan_status';

            if (Schema::hasColumn('loans', 'fine')) {
                $selects[] = 'l.fine as loan_fine';
            }

            if ($hasMembers && Schema::hasColumn('loans', 'member_id')) {
                $query->leftJoin('members as m', 'm.id', '=', 'l.member_id');
                $selects[] = 'm.name as member_name';
                $selects[] = 'm.member_code';
            }
        }

        $rows = $query
            ->select($selects)
            ->orderByDesc('lr.id')
            ->get();

        $returnIds = $rows->pluck('id')->filter()->values()->all();
        $loanIds = $rows->pluck('loan_id')->filter()->values()->all();

        $booksByReturn = [];
        if (
            $returnIds !== []
            && Schema::hasTable('loan_return_details')
            && Schema::hasColumn('loan_return_details', 'loan_detail_id')
            && Schema::hasTable('loan_details')
            && Schema::hasTable('books')
        ) {
            $hasBookCode = Schema::hasColumn('books', 'book_code');
            $hasBookCodeAlt = Schema::hasColumn('books', 'code');
            $hasQty = Schema::hasColumn('loan_return_details', 'quantity');

            $detailSelects = [
                'lrd.loan_return_id',
                'b.title',
            ];
            if ($hasBookCode) {
                $detailSelects[] = 'b.book_code';
            } elseif ($hasBookCodeAlt) {
                $detailSelects[] = 'b.code as book_code';
            }
            if ($hasQty) {
                $detailSelects[] = 'lrd.quantity';
            }

            $returnDetails = DB::table('loan_return_details as lrd')
                ->join('loan_details as ld', 'ld.id', '=', 'lrd.loan_detail_id')
                ->join('books as b', 'b.id', '=', 'ld.book_id')
                ->whereIn('lrd.loan_return_id', $returnIds)
                ->select($detailSelects)
                ->get();

            foreach ($returnDetails as $d) {
                $qty = (int) ($d->quantity ?? 1);
                $code = isset($d->book_code) && $d->book_code !== '' ? $d->book_code . ' - ' : '';
                $booksByReturn[$d->loan_return_id][] = $code . $d->title . ' (x' . $qty . ')';
            }
        }

        $booksByLoan = [];
        if (
            $loanIds !== []
            && Schema::hasTable('loan_details')
            && Schema::hasColumn('loan_details', 'loan_id')
            && Schema::hasColumn('loan_details', 'book_id')
            && Schema::hasTable('books')
        ) {
            $hasBookCode = Schema::hasColumn('books', 'book_code');
            $hasBookCodeAlt = Schema::hasColumn('books', 'code');
            $hasQty = Schema::hasColumn('loan_details', 'quantity');

            $loanDetailSelects = [
                'ld.loan_id',
                'b.title',
            ];
            if ($hasBookCode) {
                $loanDetailSelects[] = 'b.book_code';
            } elseif ($hasBookCodeAlt) {
                $loanDetailSelects[] = 'b.code as book_code';
            }
            if ($hasQty) {
                $loanDetailSelects[] = 'ld.quantity';
            }

            $loanDetails = DB::table('loan_details as ld')
                ->join('books as b', 'b.id', '=', 'ld.book_id')
                ->whereIn('ld.loan_id', $loanIds)
                ->select($loanDetailSelects)
                ->get();

            foreach ($loanDetails as $d) {
                $qty = (int) ($d->quantity ?? 1);
                $code = isset($d->book_code) && $d->book_code !== '' ? $d->book_code . ' - ' : '';
                $booksByLoan[$d->loan_id][] = $code . $d->title . ' (x' . $qty . ')';
            }
        }

        $data = $rows->map(function ($row) use ($booksByReturn, $booksByLoan) {
            $books = $booksByReturn[$row->id] ?? ($booksByLoan[$row->loan_id] ?? []);
            $fine = (float) ($row->fine ?? $row->loan_fine ?? 0);

            return [
                'id' => (int) $row->id,
                'loan_id' => $row->loan_id !== null ? (int) $row->loan_id : null,
                'loan_code' => $row->loan_code ?? null,
                'member_code' => $row->member_code ?? null,
                'member_name' => $row->member_name ?? '-',
                'books' => $books,
                'books_summary' => $books !== [] ? implode(', ', $books) : '-',
                'loan_date' => $row->loan_date ?? null,
                'due_date' => $row->due_date ?? null,
                'return_date' => $row->return_date ?? null,
                'fine' => $fine,
                'denda' => $fine,
                'status' => $row->status ?? 'approved',
                'loan_status' => $row->loan_status ?? null,
                'approved_by' => $row->approved_by ?? null,
                'approved_at' => $row->approved_at ?? null,
                'notes' => $row->notes ?? null,
                'created_at' => $row->created_at ?? null,
                'updated_at' => $row->updated_at ?? null,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }
}