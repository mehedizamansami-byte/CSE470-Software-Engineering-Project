Reusable business logic called by Controllers. Views never talk to the database; Controllers use Models and Services.

- `Ai/AiService.php`: single entry point for AI features (brand kits, style guides, captions, hashtags/SEO, product descriptions, sentiment). Calls the FastAPI AI service (`AI_DRIVER=http`) or the offline `Ai/LocalAiEngine.php`.
- `CreditService.php`, `SubscriptionService.php`: AI credits and plans (Feature 5).
- `PaymentService.php`: simulated bKash, Nagad and card checkout (Feature 6).
- `CouponService.php`, `OrderService.php`: order creation, stock adjustments, coupon validation & redemption (Features 18 and 20).
- `AnalyticsService.php`: seller analytics KPIs, simulated comment sentiment sync, and 7×24 best-time-to-post heatmap (Features 15 and 22).
- `OtpService.php`, `JwtService.php`, `EmailService.php`: OTP codes, JWT tokens and email (Feature 1).
- `AuditLogger.php`: workspace audit log (Feature 4).
- `PdfService.php`: billing invoices, order invoices, and style guide PDFs with dompdf (Features 6, 9, and 18).
- `PostReminderService.php`: post reminders (Feature 10).
