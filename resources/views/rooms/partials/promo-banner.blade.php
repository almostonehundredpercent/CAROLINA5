<section class="ber-promo ber-promo-rooms{{ ($bookingMode ?? false) ? '' : ' lobby-voucher lobby-voucher--compact' }}" aria-labelledby="rooms-ber-promo-title">
    <div class="ber-promo-layout">
        <div class="ber-promo-copy">
            <span class="ber-promo-kicker">Ber-Months Promo · Code CAROLINA</span>
            <h2 id="rooms-ber-promo-title">Free breakfast with our 22-hour stay package.</h2>
            <p>Choose the <strong>₱850 package</strong> for 22 hours to receive complimentary breakfast. Code <strong>CAROLINA</strong> gives 10% off, subject to promo terms.</p>
            <div class="ber-promo-highlights">
                <span>22-hour stay</span><span>₱850 for up to 2 guests</span><span>Breakfast included</span>
            </div>
        </div>
        <a class="button" href="{{ route('rooms.index') }}">Choose a room <span aria-hidden="true">→</span></a>
    </div>
</section>
