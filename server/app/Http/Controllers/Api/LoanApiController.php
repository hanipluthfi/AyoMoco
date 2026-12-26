<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class LoanApiController extends Controller
{
    public function index(Request $request)
    {
        $query = Loan::query()->latest('id');

        $relations = [];
        if (method_exists(Loan::class, 'member')) {
            $relations[] = 'member';
        }
        if (method_exists(Loan::class, 'details')) {
            $relations[] = 'details.book';
        } elseif (method_exists(Loan::class, 'book')) {
            $relations[] = 'book';
        }
        if ($relations !== []) {
            $query->with($relations);
        }

        $status = trim((string) $request->query('status', ''));
        if ($status !== '' && Schema::hasColumn('loans', 'status')) {
            $query->where('status', $status);
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                if (Schema::hasColumn('loans', 'loan_code')) {
                    $q->where('loan_code', 'like', "%{$search}%");
                }
                if (method_exists(Loan::class, 'member')) {
                    $q->orWhereHas('member', function ($mq) use ($search) {
                        $mq->where('name', 'like', "%{$search}%")
                            ->orWhere('member_code', 'like', "%{$search}%");
                    });
                }
            });
        }

        return response()->json([
            'data' => $query->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'member_id'       => ['required', 'integer', 'exists:members,id'],
            'loan_code'       => ['nullable', 'string', 'max:50'],
            'loan_date'       => ['nullable', 'date'],
            'borrowed_at'     => ['nullable', 'date'],
            'due_date'        => ['nullable', 'date'],
            'status'          => ['nullable', 'in:pending,approved,rejected,completed'],
            'notes'           => ['nullable', 'string'],
            'items'           => ['nullable', 'array'],
            'items.*.book_id' => ['required_with:items', 'integer', 'exists:books,id'],
            'items.*.qty'     => ['nullable', 'integer', 'min:1'],
            'book_id'         => ['nullable', 'integer', 'exists:books,id'],
            'qty'             => ['nullable', 'integer', 'min:1'],
        ]);

        $items = $validated['items'] ?? [];
        if ($items === [] && !empty($validated['book_id'])) {
            $items[] = [
                'book_id' => (int) $validated['book_id'],
                'qty'     => (int) ($validated['qty'] ?? 1),
            ];
        }

        $loan = DB::transaction(function () use ($request, $validated, $items) {
            $loanDate = $validated['loan_date']
                ?? $validated['borrowed_at']
                ?? now()->toDateString();

            $payload = [
                'member_id' => (int) $validated['member_id'],
            ];

            if (Schema::hasColumn('loans', 'loan_code')) {
                $code = trim((string) ($validated['loan_code'] ?? ''));
                if ($code === '') {
                    $nextNumber = ((int) Loan::max('id')) + 1;
                    $code = 'PJM-' . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
                }
                $payload['loan_code'] = $code;
            }

            if (Schema::hasColumn('loans', 'loan_date')) {
                $payload['loan_date'] = $loanDate;
            }
            if (Schema::hasColumn('loans', 'borrowed_at')) {
                $payload['borrowed_at'] = $loanDate;
            }
            if (Schema::hasColumn('loans', 'due_date')) {
                $payload['due_date'] = $validated['due_date'] ?? now()->addDays(7)->toDateString();
            }
            if (Schema::hasColumn('loans', 'status')) {
                $payload['status'] = $validated['status'] ?? 'approved';
            }
            if (Schema::hasColumn('loans', 'approved_by')) {
                $payload['approved_by'] = $request->user()?->id ?? User::query()->value('id');
            }
            if (Schema::hasColumn('loans', 'approved_at')) {
                $payload['approved_at'] = now();
            }
            if (Schema::hasColumn('loans', 'notes')) {
                $payload['notes'] = $validated['notes'] ?? null;
            }

            $loan = Loan::create($payload);

            $stockColumn = Schema::hasColumn('books', 'stock')
                ? 'stock'
                : (Schema::hasColumn('books', 'available_stock') ? 'available_stock' : null);

            foreach ($items as $item) {
                $bookId = (int) $item['book_id'];
                $qty = (int) ($item['qty'] ?? 1);
                $book = Book::query()->lockForUpdate()->findOrFail($bookId);

                if ($stockColumn !== null) {
                    $currentStock = (int) ($book->{$stockColumn} ?? 0);
                    if ($currentStock < $qty) {
                        throw ValidationException::withMessages([
                            'items' => ["Stok buku \"{$book->title}\" tidak mencukupi (tersisa {$currentStock})."],
                        ]);
                    }
                    $book->decrement($stockColumn, $qty);
                }

                if (method_exists($loan, 'details')) {
                    $detailData = ['book_id' => $bookId];
                    if (Schema::hasColumn('loan_details', 'qty')) {
                        $detailData['qty'] = $qty;
                    } elseif (Schema::hasColumn('loan_details', 'quantity')) {
                        $detailData['quantity'] = $qty;
                    }
                    $loan->details()->create($detailData);
                }
            }

            return $loan;
        });

        $loan->load(array_filter([
            method_exists(Loan::class, 'member') ? 'member' : null,
            method_exists(Loan::class, 'details') ? 'details.book' : null,
        ]));

        return response()->json([
            'message' => 'Transaksi peminjaman berhasil disimpan.',
            'data'    => $loan,
        ], 201);
    }

    public function show(string $id)
    {
        $loan = Loan::findOrFail($id);
        $loan->load(array_filter([
            method_exists(Loan::class, 'member') ? 'member' : null,
            method_exists(Loan::class, 'details') ? 'details.book' : null,
        ]));

        return response()->json([
            'data' => $loan,
        ]);
    }

    public function returnBook(Request $request, string $id)
    {
        $validated = $request->validate([
            'returned_at' => ['nullable', 'date'],
            'return_date' => ['nullable', 'date'],
            'fine'        => ['nullable', 'numeric', 'min:0'],
            'denda'       => ['nullable', 'numeric', 'min:0'],
            'notes'       => ['nullable', 'string'],
        ]);

        $result = DB::transaction(function () use ($request, $validated, $id) {
            $loan = Loan::query()->lockForUpdate()->findOrFail($id);

            if (Schema::hasColumn('loans', 'status') && $loan->status === 'completed') {
                throw ValidationException::withMessages([
                    'loan' => ['Transaksi peminjaman ini sudah dikembalikan.'],
                ]);
            }

            $returnedAt = $validated['return_date']
                ?? $validated['returned_at']
                ?? now()->toDateString();

            $approverId = $request->user()?->id ?? User::query()->value('id');
            $now = now();

            if (Schema::hasColumn('loans', 'returned_at')) {
                $loan->returned_at = $returnedAt;
            }
            if (Schema::hasColumn('loans', 'status')) {
                $loan->status = 'completed';
            }
            $loan->save();

            $stockColumn = Schema::hasColumn('books', 'stock')
                ? 'stock'
                : (Schema::hasColumn('books', 'available_stock') ? 'available_stock' : null);

            $loanDetails = Schema::hasTable('loan_details')
                ? DB::table('loan_details')->where('loan_id', $loan->id)->get()
                : collect();

            if ($stockColumn !== null) {
                foreach ($loanDetails as $detail) {
                    $qty = (int) ($detail->qty ?? $detail->quantity ?? 1);
                    Book::whereKey($detail->book_id)->increment($stockColumn, $qty);
                }
            }

            $returnRecord = null;

            if (Schema::hasTable('loan_returns')) {
                $returnData = ['loan_id' => $loan->id];

                if (Schema::hasColumn('loan_returns', 'return_date')) {
                    $returnData['return_date'] = $returnedAt;
                }
                if (Schema::hasColumn('loan_returns', 'returned_at')) {
                    $returnData['returned_at'] = $returnedAt;
                }
                if (Schema::hasColumn('loan_returns', 'status')) {
                    $returnData['status'] = 'approved';
                }
                if (Schema::hasColumn('loan_returns', 'approved_by')) {
                    $returnData['approved_by'] = $approverId;
                }
                if (Schema::hasColumn('loan_returns', 'approved_at')) {
                    $returnData['approved_at'] = $now;
                }
                if (Schema::hasColumn('loan_returns', 'user_id')) {
                    $returnData['user_id'] = $approverId;
                }
                if (Schema::hasColumn('loan_returns', 'notes')) {
                    $returnData['notes'] = $validated['notes'] ?? null;
                }

                $fine = $validated['fine'] ?? $validated['denda'] ?? null;
                if ($fine !== null && Schema::hasColumn('loan_returns', 'fine')) {
                    $returnData['fine'] = (float) $fine;
                }
                if ($fine !== null && Schema::hasColumn('loan_returns', 'denda')) {
                    $returnData['denda'] = (float) $fine;
                }

                if (Schema::hasColumn('loan_returns', 'created_at')) {
                    $returnData['created_at'] = $now;
                }
                if (Schema::hasColumn('loan_returns', 'updated_at')) {
                    $returnData['updated_at'] = $now;
                }

                $returnId = DB::table('loan_returns')->insertGetId($returnData);

                if (Schema::hasTable('loan_return_details')) {
                    foreach ($loanDetails as $detail) {
                        $detailPayload = [
                            'loan_return_id' => $returnId,
                            'book_id'        => $detail->book_id,
                        ];

                        if (Schema::hasColumn('loan_return_details', 'quantity')) {
                            $detailPayload['quantity'] = (int) ($detail->qty ?? $detail->quantity ?? 1);
                        } elseif (Schema::hasColumn('loan_return_details', 'qty')) {
                            $detailPayload['qty'] = (int) ($detail->qty ?? $detail->quantity ?? 1);
                        }

                        if (Schema::hasColumn('loan_return_details', 'condition')) {
                            $detailPayload['condition'] = 'good';
                        }
                        if (Schema::hasColumn('loan_return_details', 'created_at')) {
                            $detailPayload['created_at'] = $now;
                        }
                        if (Schema::hasColumn('loan_return_details', 'updated_at')) {
                            $detailPayload['updated_at'] = $now;
                        }

                        DB::table('loan_return_details')->insert($detailPayload);
                    }
                }

                $returnRecord = DB::table('loan_returns')->where('id', $returnId)->first();
            }

            return [
                'loan'   => $loan->fresh(),
                'return' => $returnRecord,
            ];
        });

        return response()->json([
            'message' => 'Pengembalian buku berhasil diproses.',
            'data'    => $result['return'] ?? $result['loan'],
            'loan'    => $result['loan'],
        ], 201);
    }

    public function destroy(string $id)
    {
        $loan = DB::transaction(function () use ($id) {
            $loan = Loan::findOrFail($id);

            $isCompleted = Schema::hasColumn('loans', 'status') && $loan->status === 'completed';
            $stockColumn = Schema::hasColumn('books', 'stock')
                ? 'stock'
                : (Schema::hasColumn('books', 'available_stock') ? 'available_stock' : null);

            $loanDetails = Schema::hasTable('loan_details')
                ? DB::table('loan_details')->where('loan_id', $loan->id)->get()
                : collect();

            if (!$isCompleted && $stockColumn !== null) {
                foreach ($loanDetails as $detail) {
                    $qty = (int) ($detail->qty ?? $detail->quantity ?? 1);
                    Book::whereKey($detail->book_id)->increment($stockColumn, $qty);
                }
            }

            if (Schema::hasTable('loan_details')) {
                DB::table('loan_details')->where('loan_id', $loan->id)->delete();
            }

            $loan->delete();

            return $loan;
        });

        return response()->json([
            'message' => 'Data peminjaman berhasil dihapus.',
            'id'      => (int) $loan->id,
        ]);
    }
}