import * as ImageManipulator from 'expo-image-manipulator';
import * as ImagePicker from 'expo-image-picker';

export type Photo = { uri: string; name: string };

/**
 * Achica la foto (lado mayor 1600 px) y la pasa a JPEG, igual que la web:
 * de 5-10 MB a ~300-600 KB, clave con datos móviles. También convierte HEIC del iPhone.
 */
async function compress(asset: ImagePicker.ImagePickerAsset, index: number): Promise<Photo> {
  const maxSide = 1600;
  const context = ImageManipulator.ImageManipulator.manipulate(asset.uri);
  if (Math.max(asset.width, asset.height) > maxSide) {
    context.resize(asset.width >= asset.height ? { width: maxSide, height: null } : { width: null, height: maxSide });
  }
  const image = await context.renderAsync();
  const result = await image.saveAsync({ format: ImageManipulator.SaveFormat.JPEG, compress: 0.82 });
  return { uri: result.uri, name: `foto-${Date.now()}-${index + 1}.jpg` };
}

/** Abre la galería o la cámara. Devuelve null si la persona canceló o no dio permiso. */
export async function pickPhotos(source: 'library' | 'camera', remaining: number): Promise<Photo[] | 'denied' | null> {
  const permission =
    source === 'camera' ? await ImagePicker.requestCameraPermissionsAsync() : await ImagePicker.requestMediaLibraryPermissionsAsync();
  if (!permission.granted) return 'denied';

  const options: ImagePicker.ImagePickerOptions = { mediaTypes: ['images'], quality: 1 };
  const result =
    source === 'camera'
      ? await ImagePicker.launchCameraAsync(options)
      : await ImagePicker.launchImageLibraryAsync({ ...options, allowsMultipleSelection: true, selectionLimit: remaining });

  if (result.canceled) return null;
  return Promise.all(result.assets.slice(0, remaining).map(compress));
}
