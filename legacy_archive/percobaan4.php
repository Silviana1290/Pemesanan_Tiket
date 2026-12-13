<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Interactive Button Grid</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            text-align: center;
            margin: 20px;
        }

        .info {
            margin-bottom: 20px;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(4, 60px);
            gap: 10px;
            justify-content: center;
        }

        .grid button {
            width: 60px;
            height: 60px;
            border: none;
            background-color: #f0f0f0;
            font-size: 16px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .grid button.selected {
            background-color: #4CAF50;
            color: white;
        }

        .grid button.occupied {
            background-color: #FF6347;
            color: white;
            cursor: not-allowed;
        }

        .summary {
            margin-top: 20px;
        }

        .hidden {
            display: none;
        }

        .payment-btn {
            margin-top: 10px;
            padding: 10px 20px;
            font-size: 16px;
            background-color: #4CAF50;
            color: white;
            border: none;
            cursor: pointer;
        }

        .payment-btn:disabled {
            background-color: #ccc;
            cursor: not-allowed;
        }
    </style>
</head>
<body>
    <div class="info">
        <h3>KA123 Penataran Dhoho</h3>
        <p>Windy Surahmi</p>
        <p>04 December 2024</p>
        <p>Surabaya -> Malang</p>
        <p>08:00:00 -> 10:00:00</p>
    </div>

    <div class="grid">
        <button>A1</button>
        <button class="occupied">A2</button>
        <button>A3</button>
        <button>A4</button>
        <button>B1</button>
        <button>B2</button>
        <button class="occupied">B3</button>
        <button>B4</button>
        <button>C1</button>
        <button>C2</button>
        <button>C3</button>
        <button>C4</button>
        <button>D1</button>
        <button>D2</button>
        <button>D3</button>
        <button>D4</button>
    </div>

    <div class="summary hidden">
        <p>Bangku yang dipilih: <span id="selected-seat">None</span></p>
        <button class="payment-btn" id="payment-button" disabled>Melanjutkan ke Pembayaran</button>
    </div>

    <script>
        const buttons = document.querySelectorAll('.grid button');
        const selectedSeatDisplay = document.getElementById('selected-seat');
        const paymentButton = document.getElementById('payment-button');
        const summarySection = document.querySelector('.summary');
        
        let selectedSeat = null;

        buttons.forEach(button => {
            if (!button.classList.contains('occupied')) {
                button.addEventListener('click', () => {
                    // Deselect previously selected seat
                    if (selectedSeat) {
                        selectedSeat.classList.remove('selected');
                    }

                    // Select the clicked seat
                    if (button !== selectedSeat) {
                        button.classList.add('selected');
                        selectedSeat = button;
                        selectedSeatDisplay.textContent = button.textContent;
                        paymentButton.disabled = false;
                        summarySection.classList.remove('hidden');
                    } else {
                        // If the same seat is clicked, deselect it
                        selectedSeat = null;
                        selectedSeatDisplay.textContent = "None";
                        paymentButton.disabled = true;
                        summarySection.classList.add('hidden');
                    }
                });
            }
        });

        paymentButton.addEventListener('click', () => {
            alert(`Anda telah memilih bangku ${selectedSeat.textContent}. Melanjutkan ke pembayaran...`);
            // Tambahkan logika untuk melanjutkan ke halaman pembayaran
        });
    </script>
</body>
</html>
