//退職日手続きの確認・完了モーダルの動ぎ
console.log('retire.js 読み込み成功！');

const retireregister = document.getElementById('retire_register');//詳細画面にある日付登録ボタン

const checkmodal = document.getElementById('retire_checkmodal');//退職日確認モーダル
const retirecancel = document.getElementById('retire_cancel');//退職日確認のキャンセルボタン
const retireconfirm = document.getElementById('retire_confirm');//退職日確認の登録ボタン

const retireCompletemodal = document.getElementById('retire_complete_modal');//退職日登録完了モーダル

const retireDateInput = document.getElementById('retire_date');//定数を設定
const retireEmployeeId = document.getElementById('retire_employee_id');



//詳細画面で登録ボタンを押したときの動き
if (retireregister && checkmodal) {
  retireregister.addEventListener('click', () => {
    checkmodal.hidden = false;
  });
}

// キャンセルボタンを押したとき
if (retirecancel && checkmodal) {
  retirecancel.addEventListener('click', () => {
    checkmodal.hidden = true;
  });
}

//退職日登録決定ボタンをおしたとき
if(retireconfirm && retireCompletemodal && checkmodal){
  retireconfirm.addEventListener('click',()=>{

    //入力フォームを取得
    const retireForm = document.querySelector('.retire-form');

    //入力内容をチェック
    if(!retireForm.checkValidity()){
      retireForm.reportValidity();
      return;
    }

    //社員IDと退職日を取得
    const employeeId = retireEmployeeId.value;
    const retireDate = retireDateInput.value;

    //PHPへデータを送信
    fetch('retire.php',{
      method:'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded'
      },
      body:new URLSearchParams({
        employee_id: employeeId,
        retire_date: retireDate
      })
    })
    .then(response => response.json())
    .then(data => {
      //更新成功した場合
      if(data.success){
        //確認モーダルを閉じる
        checkmodal.hidden = true;

        // 完了モーダルを表示
          retireCompletemodal.hidden = false;

          // 3秒後に社員一覧へ戻る
          setTimeout(() => {
            window.location.href = 'employee_kanri.php';
          }, 3000);
      }else{
        alert(data.message);
      }
    })
    .catch(error =>{
      console.error('エラー：',error);
      alert('退職日の登録に失敗しました。');
    })

  })
}

