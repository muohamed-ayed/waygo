<?php
/** Wallet top-ups and the payment flow of a ride: start, status, receipt and paying cash instead. */

namespace App\Http\Controllers;

use App\Models\PaymentTransaction;
use App\Models\Ride;
use App\Services\Payments\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    /** Wires the payment service. */
    public function __construct(private PaymentService $payments)
    {
    }

    /** Starts a wallet top-up. */
    public function topup(Request $request)
    {
        $user = $request->user();
        abort_unless($user->role === 'passenger', 403);
        $data = $request->validate([
            'amount' => ['required', 'in:' . implode(',', config('waygo.wallet_topups'))],
            'method' => ['required', 'in:' . implode(',', array_keys(config('payments.methods')))],
        ]);
        $tx = $this->payments->create($user, 'wallet_topup', $data['method'], (float) $data['amount']);

        return redirect()->route('pay.show', $tx->reference);
    }

    /** Starts the payment of a ride. */
    public function rideStart(Request $request, Ride $ride)
    {
        $user = $request->user();
        abort_unless($ride->user_id === $user->id, 403);
        abort_if(in_array($ride->status, ['completed', 'cancelled'], true), 409);
        $data = $request->validate(['method' => ['required', 'in:' . implode(',', array_keys(config('payments.methods')))]]);
        abort_if(PaymentTransaction::where('ride_id', $ride->id)->where('purpose', 'ride')->whereIn('status', ['paid'])->exists(), 409);
        $ride->update(['payment_method' => $data['method']]);
        $tx = $this->payments->create($user, 'ride', $data['method'], (float) $ride->fare_egp, $ride);

        return redirect()->route('pay.show', $tx->reference);
    }

    /** The transaction, if it belongs to this user. */
    private function own(Request $request, string $reference): PaymentTransaction
    {
        $tx = PaymentTransaction::where('reference', $reference)->firstOrFail();
        abort_unless($tx->user_id === $request->user()->id, 403);

        return $tx;
    }

    /** Shows the payment page of a transaction. */
    public function show(Request $request, string $reference)
    {
        $tx = $this->own($request, $reference);

        return view('pay.checkout', ['tx' => $tx, 'methods' => config('payments.methods')]);
    }

    /** Moves a transaction one step forward. */
    public function advance(Request $request, string $reference)
    {
        $tx = $this->own($request, $reference);
        $tx = $this->payments->advance($tx, $request);

        return redirect()->route($tx->isOpen() ? 'pay.show' : 'pay.receipt', $tx->reference);
    }

    /** The receipt of a payment. */
    public function receipt(Request $request, string $reference)
    {
        $tx = $this->own($request, $reference);
        abort_if($tx->isOpen(), 404);

        return view('pay.receipt', ['tx' => $tx->load('ride'), 'methods' => config('payments.methods')]);
    }

    /** Records that the rider paid the captain in cash. */
    public function cashInstead(Request $request, string $reference)
    {
        $tx = $this->own($request, $reference);
        abort_unless($tx->purpose === 'ride' && $tx->ride && $tx->status === 'failed', 409);
        $tx->ride->update(['payment_method' => 'cash']);

        return redirect()->route('rides.index')->with('success', __('تم تحويل دفع الرحلة إلى كاش.'));
    }

    /** The admin's payments page. */
    public function admin(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $q = PaymentTransaction::with('user:id,name')->latest('id');
        if ($request->filled('status') && in_array($request->status, PaymentTransaction::STATES, true)) {
            $q->where('status', $request->status);
        }
        if ($request->filled('method') && array_key_exists($request->method, config('payments.methods'))) {
            $q->where('method', $request->method);
        }
        $counts = PaymentTransaction::selectRaw('status, count(*) c, sum(amount_egp) s')->groupBy('status')->get()->keyBy('status');

        return view('pay.admin', ['rows' => $q->paginate(25)->withQueryString(), 'counts' => $counts, 'methods' => config('payments.methods')]);
    }
}
