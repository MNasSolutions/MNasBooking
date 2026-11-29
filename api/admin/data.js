const { verify, json, supabase } = require("./_auth");
module.exports = async (req, res) => {
  if (req.method !== "GET") return json(res, 405, { error: "Method not allowed." });
  if (!verify(req)) return json(res, 401, { error: "Please sign in again." });
  try {
    const [bookings, messages] = await Promise.all([
      supabase("bookings?select=id,name,email,phone,service,booking_date,booking_time,status,created_at&order=created_at.desc&limit=100"),
      supabase("contact_messages?select=id,name,email,subject,message,created_at&order=created_at.desc&limit=100")
    ]);
    const stats = {
      total: bookings.length,
      pending: bookings.filter(x => (x.status || "").toLowerCase() === "pending").length,
      confirmed: bookings.filter(x => (x.status || "").toLowerCase() === "confirmed").length,
      cancelled: bookings.filter(x => (x.status || "").toLowerCase() === "cancelled").length,
      messages: messages.length
    };
    return json(res, 200, { bookings, messages, stats });
  } catch (error) {
    return json(res, 500, { error: error.message || "Could not load dashboard data." });
  }
};