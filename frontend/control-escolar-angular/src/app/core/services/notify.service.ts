import { Injectable } from '@angular/core';
import Swal from 'sweetalert2';

@Injectable({ providedIn: 'root' })
export class NotifyService {
  success(message: string, title = 'Operación exitosa') {
    return Swal.fire({
      icon: 'success',
      title,
      text: message,
      confirmButtonColor: '#1B396A',
      timer: 2600,
      timerProgressBar: true,
    });
  }

  error(message: string, title = 'Error') {
    return Swal.fire({
      icon: 'error',
      title,
      text: message,
      confirmButtonColor: '#7A1C33',
    });
  }

  warning(message: string, title = 'Atención') {
    return Swal.fire({
      icon: 'warning',
      title,
      text: message,
      confirmButtonColor: '#1B396A',
    });
  }

  async confirm(
    message: string,
    title = '¿Confirmar acción?',
    confirmText = 'Sí, continuar'
  ): Promise<boolean> {
    const result = await Swal.fire({
      icon: 'question',
      title,
      text: message,
      showCancelButton: true,
      confirmButtonText: confirmText,
      cancelButtonText: 'Cancelar',
      confirmButtonColor: '#1B396A',
      cancelButtonColor: '#64748B',
      reverseButtons: true,
    });
    return result.isConfirmed;
  }
}
