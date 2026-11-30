const { json, supabase } = require("../lib/admin-auth");

module.exports = async (req, res) => {
  if (req.method !== "POST") return json(res, 405, { status: "error", message: "Method not allowed." });
  try {
    const body = req.body || {};
    const name = String(body.name || "").trim();
    const email = String(body.email || "").trim().toLowerCase();
    const phone = String(body.phone || "").trim();
    const service = String(body.service || "").trim();
    const booking_date = String(body.booking_date || "").trim();
    const booking_time = String(body.booking_time || "").trim();

    if (![name, email, phone, service, booking_date, booking_time].every(Boolean)) {
      return json(res, 400, { status: "error", message: "Please complete all required booking fields." });
    }
    if (name.length > 255 || email.length > 255 || phone.length > 50 || service.length > 100 ||
        !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) ||
        !/^\d{4}-\d{2}-\d{2}$/.test(booking_date) ||
        !/^\d{2}:\d{2}(:\d{2})?$/.test(booking_time)) {
      return json(res, 400, { status: "error", message: "Please check your name, email, phone, service, date and time." });
    }
    const date = new Date(booking_date + "T00:00:00Z");
    if (Number.isNaN(date.getTime()) || date.toISOString().slice(0,10) !== booking_date) {
      return json(res, 400, { status: "error", message: "Please choose a valid booking date." });
    }
    const rows = await supabase("bookings?select=id,name,email,phone,service,booking_date,booking_time,status,created_at", {
      method: "POST",
      headers: { Prefer: "return=representation" },
      body: JSON.stringify({ name, email, phone, service, booking_date, booking_time, status: "Pending" })
    });
    return json(res, 201, {
      status: "success",
      message: "Thank you, " + name + "! Your booking request has been received and is awaiting confirmation.",
      booking: rows && rows[0] ? { id: rows[0].id, status: rows[0].status } : null
    });
  } catch (error) {
    return json(res, 500, { status: "error", message: error.message || "We could not save your booking. Please try again." });
  }
};
