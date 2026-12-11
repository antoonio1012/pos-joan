<?php

namespace Tests\Feature;

use App\Models\Purchase;
use App\Models\Product;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DownloadsTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_download_uses_the_date_filter_and_includes_all_matching_rows(): void
    {
        $this->actingAs($this->userWithRole('karyawan'));

        $included = Transaction::create(['total_price' => 10000, 'discount' => 1000, 'paid_amount' => 10000, 'change_amount' => 1000, 'payment_method' => 'tunai']);
        $excluded = Transaction::create(['total_price' => 20000, 'discount' => 0, 'paid_amount' => 20000, 'change_amount' => 0, 'payment_method' => 'qris']);
        $included->forceFill(['created_at' => '2026-12-01 12:00:00'])->save();
        $excluded->forceFill(['created_at' => '2026-12-02 12:00:00'])->save();

        $response = $this->get(route('transactions.download', ['start_date' => '2026-12-01', 'end_date' => '2026-12-01']));

        $response->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $csv = $response->streamedContent();
        $this->assertStringContainsString('10000;1000;9000;10000;1000', $csv);
        $this->assertStringNotContainsString('2026-12-02', $csv);
    }

    public function test_purchase_download_uses_date_filter_and_requires_admin(): void
    {
        $supplier = Supplier::create(['name' => 'Supplier A']);
        Purchase::create(['supplier_id' => $supplier->id, 'purchase_date' => '2026-12-01', 'total_amount' => 12500]);
        Purchase::create(['supplier_id' => $supplier->id, 'purchase_date' => '2026-12-02', 'total_amount' => 30000]);

        $url = route('purchases.download', ['start_date' => '2026-12-01', 'end_date' => '2026-12-01']);
        $this->actingAs($this->userWithRole('karyawan'))->get($url)->assertForbidden();
        $response = $this->actingAs($this->userWithRole('admin'))->get($url);

        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Supplier A;2026-12-01;12500', $csv);
        $this->assertStringNotContainsString('2026-12-02', $csv);
    }

    public function test_receipt_download_returns_a_pdf_attachment(): void
    {
        $this->actingAs($this->userWithRole('karyawan'));
        $transaction = Transaction::create(['total_price' => 10000, 'discount' => 1000, 'paid_amount' => 10000, 'change_amount' => 1000, 'payment_method' => 'tunai']);
        $product = Product::create(['name' => 'Kabel HDMI', 'price' => 10000, 'stock' => 2]);
        $transaction->details()->create(['product_id' => $product->id, 'quantity' => 1, 'subtotal' => 10000]);

        $response = $this->get(route('transaction.receipt.download', $transaction));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('Content-Disposition', 'attachment; filename="struk-'.$transaction->id.'.pdf"');
        $this->assertStringStartsWith('%PDF-1.4', $response->getContent());
        $this->assertStringContainsString('Kabel HDMI', $response->getContent());
        $this->assertStringContainsString('Total: Rp 9.000', $response->getContent());
        $this->assertStringContainsString('%%EOF', $response->getContent());
    }

    private function userWithRole(string $name): User
    {
        $role = Role::firstOrCreate(['name' => $name]);

        return User::factory()->create(['role_id' => $role->id]);
    }
}
