ALTER TABLE refunds
    ADD COLUMN request_token CHAR(32) CHARACTER SET ascii NULL,
    ADD UNIQUE INDEX refund_request (booking_id, request_token);
