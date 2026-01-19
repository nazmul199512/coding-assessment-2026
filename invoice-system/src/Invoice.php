<?php

/**
 * Invoice Class
 *
 * Handles invoice creation and management
 * Started: 2 weeks ago
 * Last modified: Friday (was in a hurry)
 */
class Invoice {

    private $customer;
    private $items = [];
    private $discount = 0;
    private $id;
    private $createdAt;

    private static $idCounter = 0;

    public function __construct($customerName) {
        if (empty($customerName) || !is_string($customerName)) {
            throw new InvalidArgumentException("Customer name must be a non-empty string");
        }
        $this->customer = trim($customerName);
        // Use microtime with counter to avoid collisions
        $this->id = (int)(microtime(true) * 1000) + self::$idCounter++;
        $this->createdAt = date('Y-m-d H:i:s');
    }

    /**
     * Add an item to the invoice
     */
    public function addItem($name, $price, $quantity) {
        // Validate inputs
        if (empty($name) || !is_string($name)) {
            throw new InvalidArgumentException("Item name must be a non-empty string");
        }
        if (!is_numeric($price) || $price < 0) {
            throw new InvalidArgumentException("Price must be a non-negative number");
        }
        if (!is_numeric($quantity) || $quantity < 1 || floor($quantity) != $quantity) {
            throw new InvalidArgumentException("Quantity must be a positive integer");
        }

        $this->items[] = [
            'name' => $name,
            'price' => (float)$price,
            'qty' => (int)$quantity
        ];
    }

    /**
     * Calculate total
     */
    public function getTotal() {
        $total = 0;
        foreach ($this->items as $item) {
            $total += $item['price'] * $item['qty'];
        }
        return $total - $this->discount;
    }

    /**
     * Apply discount to invoice
     * TODO: Should discounts apply before or after tax?
     * TODO: Client hasn't decided on the business rules yet
     */
    public function applyDiscount($percent) {
        // Started implementing but not sure about requirements
        // throw new Exception("Not implemented - waiting on client clarification");

        // Trying basic implementation but commented out until we get clarity
        // $subtotal = $this->getTotal();
        // $this->discount = $subtotal * ($percent / 100);

        // For now just throw exception
        throw new Exception("Discount feature incomplete - need business rules from client");
    }

    /**
     * Get invoice ID
     */
    public function getId() {
        return $this->id;
    }

    /**
     * Get customer name
     */
    public function getCustomer() {
        return $this->customer;
    }

    /**
     * Get items array
     */
    public function getItems() {
        return $this->items;
    }

    /**
     * Convert invoice to array for JSON serialization
     */
    public function toArray() {
        return [
            'id' => $this->id,
            'customer' => $this->customer,
            'items' => $this->items,
            'discount' => $this->discount,
            'total' => $this->getTotal(),
            'created_at' => $this->createdAt
        ];
    }

    /**
     * Save invoice to file
     * Appends to existing invoices or creates new file
     */
    public function saveToFile($filename = 'data/invoices.json') {
        $data = $this->toArray();
        $invoices = [];

        // Load existing invoices if file exists
        if (file_exists($filename)) {
            $contents = file_get_contents($filename);
            $existing = json_decode($contents, true);
            if (is_array($existing)) {
                // Handle single invoice object (legacy format)
                if (isset($existing['id'])) {
                    $invoices = [$existing];
                } else {
                    $invoices = $existing;
                }
            }
        }

        // Check if invoice with same ID exists, update it; otherwise append
        $found = false;
        foreach ($invoices as $key => $invoice) {
            if ($invoice['id'] == $data['id']) {
                $invoices[$key] = $data;
                $found = true;
                break;
            }
        }
        if (!$found) {
            $invoices[] = $data;
        }

        file_put_contents($filename, json_encode($invoices, JSON_PRETTY_PRINT));
        return true;
    }

    /**
     * Load invoice from file by ID
     * Started this but didn't finish testing it
     */
    public static function loadFromFile($id, $filename = 'data/invoices.json') {
        if (!file_exists($filename)) {
            throw new Exception("Invoice file not found");
        }

        $contents = file_get_contents($filename);
        $invoices = json_decode($contents, true);

        // Handle both single invoice and array of invoices
        // (since saveToFile is broken and only saves one)
        if (isset($invoices['id'])) {
            $invoices = [$invoices];
        }

        foreach ($invoices as $invoiceData) {
            if ($invoiceData['id'] == $id) {
                $invoice = new Invoice($invoiceData['customer']);
                $invoice->id = $invoiceData['id'];
                $invoice->discount = $invoiceData['discount'];

                foreach ($invoiceData['items'] as $item) {
                    // This might break because of the qty/quantity issue
                    $qty = isset($item['quantity']) ? $item['quantity'] : $item['qty'];
                    $invoice->addItem($item['name'], $item['price'], $qty);
                }

                return $invoice;
            }
        }

        throw new Exception("Invoice not found: " . $id);
    }
}
