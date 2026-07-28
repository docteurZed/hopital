import { uploadApi } from '@/services'

const RESOURCE = '/file-upload'

export const FileUploadService = {
    async upload(file: File, onProgress?: (percent: number) => void) {
        const formData = new FormData()
        formData.append('file', file)

        const res = await uploadApi.post(RESOURCE, formData, {
            onUploadProgress: (progressEvent) => {
                if (!onProgress || !progressEvent.total) return

                const percent = Math.round((progressEvent.loaded * 100) / progressEvent.total)

                onProgress(percent)
            },
        })

        return res.data
    },
}
