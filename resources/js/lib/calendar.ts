/** Opens the calendar of the device, which then keeps following the feed. */
export const webcal = (url: string) => url.replace(/^https?:/, 'webcal:');

export const googleCalendar = (url: string) =>
    `https://calendar.google.com/calendar/render?cid=${encodeURIComponent(webcal(url))}`;
