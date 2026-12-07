import { ApiError, ensureCsrfCookie, readXsrfToken } from '@/lib/api'
import { API_URL } from '@/lib/config'
import type { Media } from '@/lib/types'
import { store } from '@/stores'
import { clearUser } from '@/stores/auth'

export const ACCEPTED_IMAGES = 'image/jpeg,image/png,image/webp,image/gif'
export const MAX_IMAGE_BYTES = 5 * 1024 * 1024

export const ACCEPTED_VIDEOS = 'video/mp4,video/webm'
export const MAX_VIDEO_MB = 100

async function postForm<T>(path: string, form: FormData, onProgress?: (fraction: number) => void, signal?: AbortSignal, retried = false): Promise<T> {
  await ensureCsrfCookie(retried)

  return new Promise<T>((resolve, reject) => {
    const xhr = new XMLHttpRequest()
    xhr.open('POST', `${API_URL}${path}`)
    xhr.setRequestHeader('Accept', 'application/json')
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest')
    const xsrf = readXsrfToken()
    if (xsrf) xhr.setRequestHeader('X-XSRF-TOKEN', xsrf)

    if (onProgress) {
      xhr.upload.onprogress = (event) => event.lengthComputable && onProgress(event.loaded / event.total)
    }
    xhr.onerror = () => reject(new Error('The upload failed. Check your connection and try again.'))
    xhr.onabort = () => reject(new DOMException('Upload cancelled', 'AbortError'))
    xhr.onload = () => {
      // 419 = CSRF token expired (e.g. the session timed out): refresh it and retry once.
      if (xhr.status === 419 && !retried) {
        resolve(postForm<T>(path, form, onProgress, signal, true))
        return
      }
      if (xhr.status === 401) store.dispatch(clearUser())

      let payload: { data?: T; message?: string; errors?: Record<string, string[]> } = {}
      try {
        payload = JSON.parse(xhr.responseText)
      } catch {
        // Non-JSON error pages fall through to the generic message.
      }
      if (xhr.status >= 200 && xhr.status < 300 && payload.data !== undefined) resolve(payload.data)
      else {
        const firstError = payload.errors ? Object.values(payload.errors).flat()[0] : undefined
        reject(new ApiError(firstError ?? payload.message ?? 'The file could not be uploaded.', xhr.status, payload.errors))
      }
    }

    signal?.addEventListener('abort', () => xhr.abort())
    xhr.send(form)
  })
}

/** XHR upload so the UI can show a real progress bar (0–1). */
export async function uploadImages(files: File[], onProgress?: (fraction: number) => void, signal?: AbortSignal): Promise<Media[]> {
  const tooLarge = files.find((file) => file.size > MAX_IMAGE_BYTES)
  if (tooLarge) throw new Error(`${tooLarge.name} is larger than 5 MB.`)

  const form = new FormData()
  for (const file of files) form.append('files[]', file)

  return postForm<Media[]>('/admin/media', form, onProgress, signal)
}

/** XHR instead of fetch so big videos can report upload progress (0–1). */
export async function uploadVideo(file: File, onProgress: (fraction: number) => void, signal?: AbortSignal): Promise<Media> {
  if (!ACCEPTED_VIDEOS.split(',').includes(file.type)) throw new Error(`${file.name} is not an MP4 or WebM video.`)
  if (file.size > MAX_VIDEO_MB * 1024 * 1024) throw new Error(`${file.name} is larger than ${MAX_VIDEO_MB} MB.`)

  const form = new FormData()
  form.append('file', file)

  return postForm<Media>('/admin/media/videos', form, onProgress, signal)
}
