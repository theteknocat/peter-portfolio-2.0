/** Resized versions the API can make; keep in step with ImageResizeService.php. */
export type ImagePreset = 'card' | 'slide-sm' | 'slide'

/**
 * Builds the URL of a content image at a preset size.
 *
 * `shot.png` at `card` becomes `/images/content/{type}/{slug}/card/shot.jpg`,
 * which PHP creates on first request and nginx serves from cache after that.
 * Anything that isn't a PNG or JPEG (SVG, GIF) is served as the original.
 *
 * @param type - Content type folder, e.g. 'apps'.
 * @param slug - Content item slug.
 * @param src - Bare filename of the original.
 * @param preset - Which resized version to ask for.
 * @returns A URL that is safe to use in `src` and `srcset`.
 */
export function contentImageUrl(type: string, slug: string, src: string, preset: ImagePreset): string {
  const base = `/images/content/${type}/${slug}`
  const raster = /\.(png|jpe?g)$/i
  // Encoded because a space would end a URL inside `srcset`.
  if (!raster.test(src)) return `${base}/${encodeURIComponent(src)}`
  return `${base}/${preset}/${encodeURIComponent(src.replace(raster, ''))}.jpg`
}
