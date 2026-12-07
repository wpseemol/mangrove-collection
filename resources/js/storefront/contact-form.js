import { toast } from './toaster'

const EMPTY = { name: '', phone: '', topic: '', message: '' }

/** wa.me chat link for an international number (country code included), optionally with a pre-filled message. */
const whatsappHref = (number, message) => {
  const text = message?.trim()
  return `https://wa.me/${number.replace(/\D/g, '')}${text ? `?text=${encodeURIComponent(text)}` : ''}`
}

/**
 * Contact page form: nothing is sent to our server — the message is composed into WhatsApp or the
 * visitor's email app, ready to send.
 *
 *   <div x-data="contactForm({ siteName: 'Mangrove Collection', whatsapp: '+880...', email: 'hi@...' })">
 */
export default ({ siteName, whatsapp, email }) => ({
  draft: { ...EMPTY },
  errors: {},

  set(key, value) {
    this.draft[key] = value
    delete this.errors[key]
  },

  toggleTopic(topic) {
    this.set('topic', this.draft.topic === topic ? '' : topic)
  },

  compose() {
    const { name, phone, topic, message } = this.draft
    return [`Hello ${siteName || 'Mangrove Collection'}!`, '', `Name: ${name.trim()}`, phone.trim() ? `Phone: ${phone.trim()}` : null, topic ? `Topic: ${topic}` : null, '', message.trim()]
      .filter((line) => line !== null)
      .join('\n')
  },

  submit(event) {
    const { name, phone, message } = this.draft
    const found = {}
    if (!name.trim()) found.name = 'Please tell us your name.'
    if (phone.trim() && !/^\+?[\d\s-]{6,20}$/.test(phone.trim())) found.phone = 'Enter a valid phone number, e.g. 01712345678.'
    if (message.trim().length < 10) found.message = 'Please write a little more so we can help (at least 10 characters).'
    this.errors = found
    if (Object.keys(found).length) return

    const via = event.submitter?.value === 'email' || !whatsapp ? 'email' : 'whatsapp'

    if (via === 'whatsapp' && whatsapp) {
      window.open(whatsappHref(whatsapp, this.compose()), '_blank', 'noopener,noreferrer')
      toast.success('Your message is ready in WhatsApp — just press send.')
    } else if (email) {
      const subject = `${this.draft.topic || 'Message'} from ${name.trim()}`
      window.location.href = `mailto:${email}?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(this.compose())}`
      toast.success('Your message is ready in your email app — just press send.')
    }
    this.draft = { ...EMPTY }
  },
})
